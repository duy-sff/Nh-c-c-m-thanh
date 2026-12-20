import { useState } from 'react';
import {
  BarChart3,
  Check,
  Database,
  Edit3,
  Eye,
  EyeOff,
  Play,
  Plus,
  RefreshCw,
  ShieldAlert,
  ShieldCheck,
  Square,
  Trash2,
  Users,
} from 'lucide-react';
import type {
  AnalyticsSummary,
  InstrumentFamily,
  SampleComment,
  SampleStatus,
  SearchFeedback,
  SoundSample,
  UserProfile,
} from '../types.ts';
import { getInstrumentImage, INSTRUMENT_FAMILIES } from '../data/seedCatalog.ts';

interface AdminDashboardProps {
  isAdmin: boolean;
  isSignedIn: boolean;
  samples: SoundSample[];
  comments: SampleComment[];
  feedbackList: SearchFeedback[];
  usersList: UserProfile[];
  analytics: AnalyticsSummary | null;
  activeSampleId: string | null;
  isPlaying: boolean;
  onRequestSignIn: () => void;
  onPlaySample: (sample: SoundSample) => void;
  onStopPlayback: () => void;
  onAddAdminSample: (payload: {
    title: string;
    instrumentName: string;
    family: InstrumentFamily;
    pitch: string;
    frequencyHz: number;
    durationSec: number;
    audioUrl: string;
    source: string;
    license: string;
    status: SampleStatus;
  }) => Promise<void>;
  onUpdateSample: (
    sampleId: string,
    updates: Partial<
      Pick<
        SoundSample,
        'title' | 'instrumentName' | 'family' | 'pitch' | 'source' | 'license' | 'status' | 'indexed'
      >
    >
  ) => Promise<void>;
  onDeleteSample: (sampleId: string) => Promise<void>;
  onRebuildIndex: () => Promise<void>;
  onUpdateCommentStatus: (commentId: string, status: 'approved' | 'hidden') => Promise<void>;
  onDeleteComment: (commentId: string) => Promise<void>;
  onResolveFeedback: (feedbackId: string, status: 'resolved' | 'dismissed') => Promise<void>;
  onUpdateUserRole: (uid: string, role: 'user' | 'admin') => Promise<void>;
  onRefreshAnalytics: () => void;
}

type AdminTab = 'analytics' | 'library' | 'moderation' | 'rbac';

const PITCH_FREQ: Record<string, number> = {
  C3: 130.81,
  D3: 146.83,
  G3: 196.0,
  C4: 261.63,
  D4: 293.66,
  G4: 392.0,
  A4: 440.0,
  Bb4: 466.16,
  C5: 523.25,
  D5: 587.33,
  E5: 659.25,
};

export function AdminDashboard({
  isAdmin,
  isSignedIn,
  samples,
  comments,
  feedbackList,
  usersList,
  analytics,
  activeSampleId,
  isPlaying,
  onRequestSignIn,
  onPlaySample,
  onStopPlayback,
  onAddAdminSample,
  onUpdateSample,
  onDeleteSample,
  onRebuildIndex,
  onUpdateCommentStatus,
  onDeleteComment,
  onResolveFeedback,
  onUpdateUserRole,
  onRefreshAnalytics,
}: AdminDashboardProps) {
  const [activeTab, setActiveTab] = useState<AdminTab>('analytics');
  const [indexSyncMsg, setIndexSyncMsg] = useState<string | null>(null);
  const [isSyncingIndex, setIsSyncingIndex] = useState(false);

  // Add sample form state
  const [showAddForm, setShowAddForm] = useState(false);
  const [newTitle, setNewTitle] = useState('');
  const [newInstrument, setNewInstrument] = useState('');
  const [newFamily, setNewFamily] = useState<InstrumentFamily>('Dây');
  const [newPitch, setNewPitch] = useState('C4');
  const [newSource, setNewSource] = useState('Phòng thu Âm Sắc');
  const [newLicense, setNewLicense] = useState('CC BY 4.0');
  const [addingSample, setAddingSample] = useState(false);

  // Edit sample inline state
  const [editingSample, setEditingSample] = useState<SoundSample | null>(null);
  const [editTitle, setEditTitle] = useState('');
  const [editInstrument, setEditInstrument] = useState('');
  const [editFamily, setEditFamily] = useState<InstrumentFamily>('Dây');
  const [editPitch, setEditPitch] = useState('C4');
  const [editSource, setEditSource] = useState('');

  // Analytics hover day index
  const [hoveredDayIdx, setHoveredDayIdx] = useState<number | null>(null);

  if (!isAdmin) {
    return (
      <section className="bg-white border border-slate-200 rounded-xl p-8 space-y-6">
        <div className="flex items-start gap-4">
          <ShieldAlert className="w-7 h-7 text-amber-700 shrink-0 mt-0.5" />
          <div className="space-y-2">
            <h2 className="text-xl font-semibold text-slate-900">
              Trang Quản trị viên (Admin) &amp; Phân quyền hệ thống
            </h2>
            <p className="text-sm text-slate-600 max-w-2xl">
              {isSignedIn
                ? 'Tài khoản hiện tại của bạn đang ở phân quyền Người dùng chuẩn. Chỉ tài khoản Quản trị viên được cấp quyền mới có thể truy cập bảng điều khiển quản lý kho nhạc cụ, kiểm duyệt nội dung tải lên, phân quyền người dùng và thống kê truy cập.'
                : 'Vui lòng đăng nhập bằng tài khoản Quản trị viên để truy cập bảng điều khiển quản trị.'}
            </p>
          </div>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2 border-t border-slate-200">
          <div className="border border-slate-200 rounded-xl p-5 space-y-2">
            <h3 className="text-sm font-semibold text-slate-900">Quyền hạn Người dùng (User)</h3>
            <ul className="text-sm text-slate-600 space-y-1.5 list-disc list-inside">
              <li>Nghe, tìm kiếm, lọc theo họ/cao độ và so sánh A/B các mẫu đã công bố.</li>
              <li>Tải lên âm mẫu để AI nhận diện giai điệu &amp; nhạc cụ phù hợp.</li>
              <li>Gửi bình luận, đánh giá chất lượng 1–5 sao và tải file WAV.</li>
              <li>Đóng góp mẫu âm thanh mới vào hàng đợi chờ admin kiểm duyệt.</li>
            </ul>
          </div>
          <div className="border border-slate-200 rounded-xl p-5 space-y-2">
            <h3 className="text-sm font-semibold text-slate-900">Quyền hạn Quản trị viên (Admin)</h3>
            <ul className="text-sm text-slate-600 space-y-1.5 list-disc list-inside">
              <li>Thêm, sửa nhãn, công bố/gỡ bỏ, xóa mẫu và đồng bộ chỉ mục tìm kiếm AI.</li>
              <li>Kiểm duyệt mẫu đóng góp, xử lý bình luận bị báo cáo và phản hồi kết quả AI.</li>
              <li>Phân quyền thành viên (User / Admin) và theo dõi thống kê truy cập / lượt tải file.</li>
            </ul>
          </div>
        </div>

        {!isSignedIn && (
          <div>
            <button
              type="button"
              onClick={onRequestSignIn}
              className="px-4 py-2 text-sm font-medium bg-slate-900 text-white rounded-lg hover:bg-slate-800 transition-colors"
            >
              Đăng nhập Google
            </button>
          </div>
        )}
      </section>
    );
  }

  const pendingSamples = samples.filter((s) => s.status === 'pending');
  const flaggedOrPendingComments = comments.filter(
    (c) => c.status === 'flagged' || c.status === 'hidden'
  );
  const openFeedback = feedbackList.filter((f) => f.status === 'open');
  const moderationCount =
    pendingSamples.length + openFeedback.length + flaggedOrPendingComments.length;

  const handleCreateAdminSample = async (e: React.FormEvent) => {
    e.preventDefault();
    setAddingSample(true);
    try {
      const freq = PITCH_FREQ[newPitch] || 261.63;
      const slug = `${newFamily}-${newPitch}-${Date.now().toString(36)}`;
      await onAddAdminSample({
        title: newTitle.trim(),
        instrumentName: newInstrument.trim(),
        family: newFamily,
        pitch: newPitch,
        frequencyHz: freq,
        durationSec: 2.5,
        audioUrl: `/api/audio/${encodeURIComponent(slug)}?family=${encodeURIComponent(
          newFamily
        )}&freq=${freq}&dur=2.5&variant=1`,
        source: newSource.trim(),
        license: newLicense,
        status: 'published',
      });
      setNewTitle('');
      setNewInstrument('');
      setShowAddForm(false);
    } finally {
      setAddingSample(false);
    }
  };

  const startEdit = (sample: SoundSample) => {
    setEditingSample(sample);
    setEditTitle(sample.title);
    setEditInstrument(sample.instrumentName);
    setEditFamily(sample.family);
    setEditPitch(sample.pitch);
    setEditSource(sample.source);
  };

  const saveEdit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!editingSample) return;
    await onUpdateSample(editingSample.id, {
      title: editTitle.trim(),
      instrumentName: editInstrument.trim(),
      family: editFamily,
      pitch: editPitch,
      source: editSource.trim(),
    });
    setEditingSample(null);
  };

  const handleSyncIndex = async () => {
    setIsSyncingIndex(true);
    setIndexSyncMsg(null);
    try {
      await onRebuildIndex();
      setIndexSyncMsg(
        `Đã đồng bộ chỉ mục tìm kiếm cho ${samples.filter((s) => s.status === 'published').length} mẫu công bố lúc ${new Date().toLocaleTimeString('vi-VN')}.`
      );
    } finally {
      setIsSyncingIndex(false);
    }
  };

  return (
    <section aria-labelledby="admin-console-heading" className="space-y-6">
      {/* Header & Sub-navigation */}
      <div className="bg-white border border-slate-200 rounded-xl p-6 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
        <div>
          <h2 id="admin-console-heading" className="text-xl font-semibold text-slate-900">
            Trang Quản trị Hệ thống &amp; Bảng điều khiển Admin
          </h2>
          <p className="text-sm text-slate-600 mt-1">
            Thống kê lượt truy cập &amp; lượt tải file, quản lý kho nhạc cụ, kiểm duyệt nội dung tải lên và phân quyền người dùng.
          </p>
        </div>

        <div className="flex items-center gap-1 p-1 bg-slate-100 rounded-lg overflow-x-auto shrink-0">
          <button
            type="button"
            onClick={() => {
              setActiveTab('analytics');
              onRefreshAnalytics();
            }}
            className={`inline-flex items-center gap-2 px-3.5 py-2 text-xs font-medium rounded-md transition-colors whitespace-nowrap shrink-0 ${
              activeTab === 'analytics'
                ? 'bg-white text-slate-900 shadow-sm'
                : 'text-slate-600 hover:text-slate-900'
            }`}
          >
            <BarChart3 className="w-4 h-4" />
            Thống kê truy cập &amp; Tải file
          </button>
          <button
            type="button"
            onClick={() => setActiveTab('library')}
            className={`inline-flex items-center gap-2 px-3.5 py-2 text-xs font-medium rounded-md transition-colors whitespace-nowrap shrink-0 ${
              activeTab === 'library'
                ? 'bg-white text-slate-900 shadow-sm'
                : 'text-slate-600 hover:text-slate-900'
            }`}
          >
            <Database className="w-4 h-4" />
            Quản lý kho nhạc cụ ({samples.length})
          </button>
          <button
            type="button"
            onClick={() => setActiveTab('moderation')}
            className={`inline-flex items-center gap-2 px-3.5 py-2 text-xs font-medium rounded-md transition-colors whitespace-nowrap shrink-0 ${
              activeTab === 'moderation'
                ? 'bg-white text-slate-900 shadow-sm'
                : 'text-slate-600 hover:text-slate-900'
            }`}
          >
            <ShieldCheck className="w-4 h-4" />
            Kiểm duyệt nội dung ({moderationCount})
          </button>
          <button
            type="button"
            onClick={() => setActiveTab('rbac')}
            className={`inline-flex items-center gap-2 px-3.5 py-2 text-xs font-medium rounded-md transition-colors whitespace-nowrap shrink-0 ${
              activeTab === 'rbac'
                ? 'bg-white text-slate-900 shadow-sm'
                : 'text-slate-600 hover:text-slate-900'
            }`}
          >
            <Users className="w-4 h-4" />
            Phân quyền ({usersList.length})
          </button>
        </div>
      </div>

      {/* Persistent Executive KPI Summary Strip */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {[
          {
            label: 'Tổng lượt truy cập (7 ngày)',
            value: analytics?.totalVisits ?? 0,
            sub: 'Lưu lượng vào kho âm thanh',
          },
          {
            label: 'Tổng lượt tải file WAV',
            value: analytics?.totalDownloads ?? 0,
            sub: 'File nhạc cụ đã tải về',
          },
          {
            label: 'Tổng lượt nghe thử mẫu',
            value: analytics?.totalPlays ?? 0,
            sub: 'Phát trực tiếp & So sánh A/B',
          },
          {
            label: 'Lượt nhận diện giai điệu AI',
            value: analytics?.totalAiSearches ?? 0,
            sub: 'Phân tích âm sắc & cao độ',
          },
        ].map((kpi) => (
          <div
            key={kpi.label}
            className="bg-white border border-slate-200 rounded-xl p-5 space-y-1"
          >
            <p className="text-xs font-medium text-slate-500">{kpi.label}</p>
            <p className="text-2xl font-bold font-mono tabular-nums text-slate-900">
              {kpi.value.toLocaleString('vi-VN')}
            </p>
            <p className="text-xs text-slate-500">{kpi.sub}</p>
          </div>
        ))}
      </div>

      {/* TAB 1: Analytics Dashboard */}
      {activeTab === 'analytics' && (
        <div className="space-y-6">
          {analytics && (
            <div className="bg-white border border-slate-200 rounded-xl p-6 space-y-4">
              <div className="flex flex-wrap items-center justify-between gap-4">
                <div>
                  <h3 className="text-base font-semibold text-slate-900">
                    Biểu đồ lưu lượng truy cập &amp; lượt tải file theo ngày
                  </h3>
                  <p className="text-xs text-slate-500">
                    Di chuột vào từng cột ngày để xem chi tiết lượt truy cập, nghe mẫu, tải file và nhận diện AI.
                  </p>
                </div>
                <div className="flex items-center gap-4 text-xs text-slate-700">
                  <span className="inline-flex items-center gap-1.5">
                    <span className="w-3 h-3 bg-slate-900 rounded-sm inline-block" />
                    Lượt truy cập
                  </span>
                  <span className="inline-flex items-center gap-1.5">
                    <span className="w-3 h-3 bg-amber-600 rounded-sm inline-block" />
                    Lượt tải file
                  </span>
                </div>
              </div>

              <div className="w-full overflow-x-auto">
                <div className="min-w-[560px]">
                  <svg
                    viewBox="0 0 700 240"
                    className="w-full h-60"
                    role="img"
                    aria-label="Biểu đồ thống kê truy cập và lượt tải file"
                  >
                    {[0, 1, 2, 3, 4].map((step) => {
                      const y = 20 + step * 44;
                      return (
                        <line
                          key={step}
                          x1="44"
                          y1={y}
                          x2="680"
                          y2={y}
                          stroke="#E2E8F0"
                          strokeDasharray="3 3"
                        />
                      );
                    })}

                    {(() => {
                      const maxVal = Math.max(
                        ...analytics.dailySeries.map((d) => Math.max(d.visits, d.downloads)),
                        100
                      );
                      return analytics.dailySeries.map((d, idx) => {
                        const groupX = 68 + idx * 88;
                        const visitH = Math.round((d.visits / maxVal) * 165);
                        const dlH = Math.round((d.downloads / maxVal) * 165);
                        const isHovered = hoveredDayIdx === idx;
                        return (
                          <g
                            key={d.dayKey}
                            onMouseEnter={() => setHoveredDayIdx(idx)}
                            onMouseLeave={() => setHoveredDayIdx(null)}
                            className="cursor-pointer"
                          >
                            {isHovered && (
                              <rect
                                x={groupX - 10}
                                y={14}
                                width={66}
                                height={190}
                                rx={6}
                                fill="#F8FAFC"
                              />
                            )}
                            <rect
                              x={groupX}
                              y={196 - visitH}
                              width={20}
                              height={visitH}
                              rx={3}
                              fill="#0F172A"
                            />
                            <rect
                              x={groupX + 24}
                              y={196 - dlH}
                              width={20}
                              height={dlH}
                              rx={3}
                              fill="#D97706"
                            />
                            <text
                              x={groupX + 22}
                              y={218}
                              textAnchor="middle"
                              fontSize="11"
                              fill="#475569"
                              fontFamily="JetBrains Mono, monospace"
                            >
                              {d.label}
                            </text>
                          </g>
                        );
                      });
                    })()}
                  </svg>
                </div>
              </div>

              {hoveredDayIdx !== null && analytics.dailySeries[hoveredDayIdx] && (
                <div className="text-xs font-mono tabular-nums text-slate-700 bg-slate-50 border border-slate-200 rounded-lg px-4 py-2 flex flex-wrap gap-4">
                  <span>Ngày {analytics.dailySeries[hoveredDayIdx].label}:</span>
                  <span>Truy cập: {analytics.dailySeries[hoveredDayIdx].visits}</span>
                  <span>Nghe thử: {analytics.dailySeries[hoveredDayIdx].plays}</span>
                  <span>Tải WAV: {analytics.dailySeries[hoveredDayIdx].downloads}</span>
                  <span>Nhận diện AI: {analytics.dailySeries[hoveredDayIdx].aiSearches}</span>
                </div>
              )}
            </div>
          )}

          <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div className="bg-white border border-slate-200 rounded-xl p-6 space-y-4">
              <h3 className="text-base font-semibold text-slate-900">
                Lượt tải file &amp; lượt nghe theo họ nhạc cụ
              </h3>
              <table className="w-full text-left border-collapse text-sm">
                <thead>
                  <tr className="border-b border-slate-200 text-xs text-slate-500">
                    <th className="py-2 font-semibold">Họ nhạc cụ</th>
                    <th className="py-2 font-semibold text-right">Lượt nghe</th>
                    <th className="py-2 font-semibold text-right">Lượt tải</th>
                    <th className="py-2 font-semibold text-right">Tỷ lệ tải</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-200">
                  {(analytics?.familyDownloads || []).map((row) => {
                    const rate =
                      row.plays > 0 ? ((row.downloads / row.plays) * 100).toFixed(1) : '0.0';
                    return (
                      <tr key={row.family}>
                        <td className="py-2.5 font-medium text-slate-900">{row.family}</td>
                        <td className="py-2.5 text-right font-mono tabular-nums text-slate-700">
                          {row.plays}
                        </td>
                        <td className="py-2.5 text-right font-mono tabular-nums text-slate-900 font-semibold">
                          {row.downloads}
                        </td>
                        <td className="py-2.5 text-right font-mono tabular-nums text-amber-800">
                          {rate}%
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>

            <div className="bg-white border border-slate-200 rounded-xl p-6 space-y-4">
              <h3 className="text-base font-semibold text-slate-900">
                Top mẫu nhạc cụ được tải nhiều nhất
              </h3>
              <div className="divide-y divide-slate-200">
                {[...samples]
                  .sort((a, b) => b.downloadCount - a.downloadCount)
                  .slice(0, 5)
                  .map((s, idx) => (
                    <div key={s.id} className="py-2.5 flex items-center justify-between gap-3">
                      <div className="flex items-center gap-3 min-w-0">
                        <span className="text-xs font-mono text-slate-400 w-5">
                          0{idx + 1}.
                        </span>
                        <img
                          src={getInstrumentImage(s.instrumentName, s.family)}
                          alt={s.instrumentName}
                          referrerPolicy="no-referrer"
                          className="w-9 h-9 rounded-md object-cover shrink-0 border border-slate-200"
                        />
                        <div className="min-w-0">
                          <p className="text-sm font-medium text-slate-900 truncate">{s.title}</p>
                          <p className="text-xs text-slate-500">
                            {s.instrumentName} · {s.family}
                          </p>
                        </div>
                      </div>
                      <span className="text-xs font-mono tabular-nums font-semibold text-slate-900 shrink-0">
                        {s.downloadCount} lượt tải
                      </span>
                    </div>
                  ))}
              </div>
            </div>
          </div>
        </div>
      )}

      {/* TAB 2: Library Management */}
      {activeTab === 'library' && (
        <div className="bg-white border border-slate-200 rounded-xl p-6 space-y-5">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <h3 className="text-base font-semibold text-slate-900">
              Quản lý kho nhạc cụ &amp; Chỉ mục tìm kiếm AI
            </h3>
            <div className="flex flex-wrap items-center gap-3">
              <button
                type="button"
                onClick={handleSyncIndex}
                disabled={isSyncingIndex}
                className="inline-flex items-center gap-2 px-3.5 py-2 text-xs font-medium bg-white border border-slate-300 text-slate-900 rounded-lg hover:bg-slate-100 disabled:opacity-50 transition-colors whitespace-nowrap"
              >
                <RefreshCw className={`w-3.5 h-3.5 ${isSyncingIndex ? 'animate-spin' : ''}`} />
                Cập nhật danh sách tìm kiếm
              </button>
              <button
                type="button"
                onClick={() => setShowAddForm((prev) => !prev)}
                className="inline-flex items-center gap-2 px-3.5 py-2 text-xs font-medium bg-slate-900 text-white rounded-lg hover:bg-slate-800 transition-colors whitespace-nowrap"
              >
                <Plus className="w-3.5 h-3.5" />
                {showAddForm ? 'Đóng biểu mẫu' : 'Thêm mẫu mới'}
              </button>
            </div>
          </div>

          {indexSyncMsg && (
            <div
              role="status"
              className="px-4 py-2.5 bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm rounded-lg"
            >
              {indexSyncMsg}
            </div>
          )}

          {showAddForm && (
            <form
              onSubmit={handleCreateAdminSample}
              className="border border-slate-200 bg-slate-50/70 rounded-xl p-5 space-y-4"
            >
              <h4 className="text-sm font-semibold text-slate-900">Thêm mẫu mới vào kho</h4>
              <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                  <label className="block text-xs font-medium text-slate-700 mb-1">Tên mẫu</label>
                  <input
                    type="text"
                    required
                    value={newTitle}
                    onChange={(e) => setNewTitle(e.target.value)}
                    placeholder="Đàn Bầu G4 #01"
                    className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
                  />
                </div>
                <div>
                  <label className="block text-xs font-medium text-slate-700 mb-1">Nhạc cụ</label>
                  <input
                    type="text"
                    required
                    value={newInstrument}
                    onChange={(e) => setNewInstrument(e.target.value)}
                    placeholder="Đàn Bầu"
                    className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
                  />
                </div>
                <div>
                  <label className="block text-xs font-medium text-slate-700 mb-1">Họ nhạc cụ</label>
                  <select
                    value={newFamily}
                    onChange={(e) => setNewFamily(e.target.value as InstrumentFamily)}
                    className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
                  >
                    {INSTRUMENT_FAMILIES.map((f) => (
                      <option key={f} value={f}>
                        {f}
                      </option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="block text-xs font-medium text-slate-700 mb-1">Cao độ</label>
                  <select
                    value={newPitch}
                    onChange={(e) => setNewPitch(e.target.value)}
                    className="w-full px-3 py-2 text-sm font-mono bg-white border border-slate-300 rounded-lg"
                  >
                    {Object.keys(PITCH_FREQ).map((p) => (
                      <option key={p} value={p}>
                        {p}
                      </option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="block text-xs font-medium text-slate-700 mb-1">Nguồn thu</label>
                  <input
                    type="text"
                    required
                    value={newSource}
                    onChange={(e) => setNewSource(e.target.value)}
                    className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
                  />
                </div>
                <div>
                  <label className="block text-xs font-medium text-slate-700 mb-1">Giấy phép</label>
                  <select
                    value={newLicense}
                    onChange={(e) => setNewLicense(e.target.value)}
                    className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
                  >
                    <option value="CC BY 4.0">CC BY 4.0</option>
                    <option value="CC0 1.0 Public Domain">CC0 1.0 Public Domain</option>
                    <option value="Studio Royalty-Free">Studio Royalty-Free</option>
                  </select>
                </div>
              </div>
              <div className="flex justify-end">
                <button
                  type="submit"
                  disabled={addingSample}
                  className="px-4 py-2 text-sm font-medium bg-amber-700 text-white rounded-lg hover:bg-amber-800 disabled:opacity-50"
                >
                  {addingSample ? 'Đang lưu...' : 'Lưu & Công bố mẫu'}
                </button>
              </div>
            </form>
          )}

          {editingSample && (
            <form
              onSubmit={saveEdit}
              className="border border-amber-200 bg-amber-50/50 rounded-xl p-5 space-y-4"
            >
              <div className="flex items-center justify-between">
                <h4 className="text-sm font-semibold text-slate-900">
                  Sửa nhãn mẫu: {editingSample.title}
                </h4>
                <button
                  type="button"
                  onClick={() => setEditingSample(null)}
                  className="text-xs text-slate-600 hover:text-slate-900"
                >
                  Hủy
                </button>
              </div>
              <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <input
                  type="text"
                  required
                  value={editTitle}
                  onChange={(e) => setEditTitle(e.target.value)}
                  aria-label="Tên mẫu"
                  className="px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
                />
                <input
                  type="text"
                  required
                  value={editInstrument}
                  onChange={(e) => setEditInstrument(e.target.value)}
                  aria-label="Tên nhạc cụ"
                  className="px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
                />
                <select
                  value={editFamily}
                  onChange={(e) => setEditFamily(e.target.value as InstrumentFamily)}
                  aria-label="Họ nhạc cụ"
                  className="px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
                >
                  {INSTRUMENT_FAMILIES.map((f) => (
                    <option key={f} value={f}>
                      {f}
                    </option>
                  ))}
                </select>
                <input
                  type="text"
                  required
                  value={editPitch}
                  onChange={(e) => setEditPitch(e.target.value)}
                  aria-label="Cao độ"
                  className="px-3 py-2 text-sm font-mono bg-white border border-slate-300 rounded-lg"
                />
                <input
                  type="text"
                  required
                  value={editSource}
                  onChange={(e) => setEditSource(e.target.value)}
                  aria-label="Nguồn thu"
                  className="px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
                />
              </div>
              <div className="flex justify-end">
                <button
                  type="submit"
                  className="px-4 py-1.5 text-xs font-medium bg-slate-900 text-white rounded-lg hover:bg-slate-800"
                >
                  Lưu thay đổi
                </button>
              </div>
            </form>
          )}

          <div className="overflow-x-auto border border-slate-200 rounded-xl">
            <table className="w-full text-left border-collapse text-sm">
              <thead>
                <tr className="bg-slate-50 border-b border-slate-200 text-xs text-slate-600">
                  <th className="py-3 px-4 font-semibold">Mẫu âm thanh</th>
                  <th className="py-3 px-4 font-semibold">Họ / Cao độ</th>
                  <th className="py-3 px-4 font-semibold">Trạng thái</th>
                  <th className="py-3 px-4 font-semibold text-right">Nghe / Tải</th>
                  <th className="py-3 px-4 font-semibold text-right">Thao tác</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-200">
                {samples.map((s) => {
                  const isCurrent = activeSampleId === s.id && isPlaying;
                  const statusLabel =
                    s.status === 'published'
                      ? 'Đang công bố'
                      : s.status === 'pending'
                        ? 'Chờ duyệt'
                        : s.status === 'unpublished'
                          ? 'Đã gỡ'
                          : 'Từ chối';
                  return (
                    <tr key={s.id} className="hover:bg-slate-50/70">
                      <td className="py-3 px-4">
                        <div className="flex items-center gap-3">
                          <img
                            src={getInstrumentImage(s.instrumentName, s.family)}
                            alt={s.instrumentName}
                            referrerPolicy="no-referrer"
                            className="w-9 h-9 rounded-md object-cover shrink-0 border border-slate-200"
                          />
                          <div>
                            <p className="font-medium text-slate-900">{s.title}</p>
                            <p className="text-xs text-slate-500">
                              {s.instrumentName} · {s.uploaderName}
                            </p>
                          </div>
                        </div>
                      </td>
                      <td className="py-3 px-4 text-xs text-slate-700">
                        {s.family} · <span className="font-mono">{s.pitch}</span>
                      </td>
                      <td className="py-3 px-4 text-xs">
                        <span
                          className={`font-medium ${
                            s.status === 'published'
                              ? 'text-emerald-700'
                              : s.status === 'pending'
                                ? 'text-amber-700'
                                : 'text-slate-500'
                          }`}
                        >
                          {statusLabel}
                        </span>
                        <span className="text-slate-400"> · </span>
                        <span className="text-slate-500">
                          {s.indexed ? 'Đã lập chỉ mục' : 'Chưa lập chỉ mục'}
                        </span>
                      </td>
                      <td className="py-3 px-4 text-right font-mono tabular-nums text-xs text-slate-700">
                        {s.playCount} / {s.downloadCount}
                      </td>
                      <td className="py-3 px-4">
                        <div className="flex items-center justify-end gap-1.5">
                          <button
                            type="button"
                            onClick={() => (isCurrent ? onStopPlayback() : onPlaySample(s))}
                            className="px-2.5 py-1.5 text-xs font-medium bg-white border border-slate-300 text-slate-800 rounded-md hover:bg-slate-100 whitespace-nowrap"
                          >
                            {isCurrent ? (
                              <span className="inline-flex items-center gap-1">
                                <Square className="w-3 h-3" /> Dừng: {s.title}
                              </span>
                            ) : (
                              <span className="inline-flex items-center gap-1">
                                <Play className="w-3 h-3" /> Phát: {s.title}
                              </span>
                            )}
                          </button>

                          <button
                            type="button"
                            onClick={() => startEdit(s)}
                            className="p-1.5 text-slate-600 hover:text-slate-900 border border-slate-200 rounded-md"
                            title="Sửa nhãn"
                            aria-label={`Sửa nhãn ${s.title}`}
                          >
                            <Edit3 className="w-3.5 h-3.5" />
                          </button>

                          <button
                            type="button"
                            onClick={() =>
                              onUpdateSample(s.id, {
                                status: s.status === 'published' ? 'unpublished' : 'published',
                                indexed: s.status !== 'published',
                              })
                            }
                            className="px-2.5 py-1.5 text-xs font-medium border border-slate-200 rounded-md text-slate-700 hover:bg-slate-100 whitespace-nowrap"
                          >
                            {s.status === 'published' ? 'Gỡ mẫu' : 'Công bố'}
                          </button>

                          <button
                            type="button"
                            onClick={() => onDeleteSample(s.id)}
                            className="p-1.5 text-slate-500 hover:text-red-700 border border-slate-200 rounded-md"
                            title="Xóa mẫu"
                            aria-label={`Xóa ${s.title}`}
                          >
                            <Trash2 className="w-3.5 h-3.5" />
                          </button>
                        </div>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {/* TAB 3: Moderation Queue & Feedback */}
      {activeTab === 'moderation' && (
        <div className="space-y-6">
          <div className="bg-white border border-slate-200 rounded-xl p-6 space-y-4">
            <h3 className="text-base font-semibold text-slate-900">
              Mẫu âm thanh người dùng tải lên chờ kiểm duyệt ({pendingSamples.length})
            </h3>
            {pendingSamples.length === 0 ? (
              <p className="text-sm text-slate-500">Không có mẫu âm thanh nào đang chờ kiểm duyệt.</p>
            ) : (
              <div className="divide-y divide-slate-200 border border-slate-200 rounded-xl">
                {pendingSamples.map((s) => (
                  <div
                    key={s.id}
                    className="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                  >
                    <div className="space-y-1">
                      <p className="text-sm font-semibold text-slate-900">
                        {s.title} · {s.instrumentName}
                      </p>
                      <p className="text-xs text-slate-600">
                        Họ {s.family} · Cao độ {s.pitch} · Đóng góp bởi {s.uploaderName} · Nguồn:{' '}
                        {s.source}
                      </p>
                    </div>
                    <div className="flex items-center gap-2 shrink-0">
                      <button
                        type="button"
                        onClick={() => onPlaySample(s)}
                        className="px-3 py-1.5 text-xs font-medium border border-slate-300 rounded-lg hover:bg-slate-100"
                      >
                        Phát: {s.title}
                      </button>
                      <button
                        type="button"
                        onClick={() =>
                          onUpdateSample(s.id, { status: 'published', indexed: true })
                        }
                        className="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium bg-emerald-700 text-white rounded-lg hover:bg-emerald-800"
                      >
                        <Check className="w-3.5 h-3.5" />
                        Duyệt &amp; Công bố
                      </button>
                      <button
                        type="button"
                        onClick={() =>
                          onUpdateSample(s.id, { status: 'rejected', indexed: false })
                        }
                        className="px-3 py-1.5 text-xs font-medium border border-red-300 text-red-700 rounded-lg hover:bg-red-50"
                      >
                        Từ chối
                      </button>
                    </div>
                  </div>
                ))}
              </div>
            )}
          </div>

          <div className="bg-white border border-slate-200 rounded-xl p-6 space-y-4">
            <h3 className="text-base font-semibold text-slate-900">
              Danh sách phản hồi kết quả AI không phù hợp ({feedbackList.length})
            </h3>
            {feedbackList.length === 0 ? (
              <p className="text-sm text-slate-500">Chưa có phản hồi báo lỗi kết quả tìm kiếm nào.</p>
            ) : (
              <div className="overflow-x-auto border border-slate-200 rounded-xl">
                <table className="w-full text-left border-collapse text-sm">
                  <thead>
                    <tr className="bg-slate-50 border-b border-slate-200 text-xs text-slate-600">
                      <th className="py-3 px-4 font-semibold">Mẫu &amp; Mã truy vấn</th>
                      <th className="py-3 px-4 font-semibold">Lý do phản hồi</th>
                      <th className="py-3 px-4 font-semibold">Người gửi</th>
                      <th className="py-3 px-4 font-semibold">Trạng thái</th>
                      <th className="py-3 px-4 font-semibold text-right">Xử lý</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-200">
                    {feedbackList.map((fb) => (
                      <tr key={fb.id}>
                        <td className="py-3 px-4">
                          <p className="font-medium text-slate-900">{fb.sampleTitle}</p>
                          <p className="text-xs font-mono text-slate-500">
                            {fb.queryId} · Dự đoán: {fb.predictedFamily}
                          </p>
                        </td>
                        <td className="py-3 px-4 text-slate-700 max-w-xs">{fb.reason}</td>
                        <td className="py-3 px-4 text-xs text-slate-600">{fb.reporterName}</td>
                        <td className="py-3 px-4 text-xs font-medium">
                          {fb.status === 'open'
                            ? 'Chờ xử lý'
                            : fb.status === 'resolved'
                              ? 'Đã xử lý'
                              : 'Đã bỏ qua'}
                        </td>
                        <td className="py-3 px-4 text-right space-x-2 whitespace-nowrap">
                          {fb.status === 'open' && (
                            <>
                              <button
                                type="button"
                                onClick={() => onResolveFeedback(fb.id, 'resolved')}
                                className="px-2.5 py-1 text-xs font-medium bg-slate-900 text-white rounded-md hover:bg-slate-800"
                              >
                                Đánh dấu đã xử lý
                              </button>
                              <button
                                type="button"
                                onClick={() => onResolveFeedback(fb.id, 'dismissed')}
                                className="px-2.5 py-1 text-xs font-medium border border-slate-300 rounded-md hover:bg-slate-100"
                              >
                                Bỏ qua
                              </button>
                            </>
                          )}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </div>

          <div className="bg-white border border-slate-200 rounded-xl p-6 space-y-4">
            <h3 className="text-base font-semibold text-slate-900">
              Kiểm duyệt bình luận &amp; đánh giá âm thanh ({comments.length})
            </h3>
            <div className="divide-y divide-slate-200 border border-slate-200 rounded-xl">
              {comments.map((cmt) => (
                <div
                  key={cmt.id}
                  className="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                >
                  <div className="space-y-1">
                    <div className="flex flex-wrap items-center gap-2 text-xs">
                      <span className="font-semibold text-slate-900">{cmt.authorName}</span>
                      <span className="text-slate-400">·</span>
                      <span className="font-mono text-amber-700">{cmt.rating}/5 sao</span>
                      <span className="text-slate-400">·</span>
                      <span className="text-slate-600">{cmt.qualityTag}</span>
                      <span className="text-slate-400">·</span>
                      <span
                        className={`font-medium ${
                          cmt.status === 'flagged'
                            ? 'text-red-700'
                            : cmt.status === 'hidden'
                              ? 'text-slate-500'
                              : 'text-emerald-700'
                        }`}
                      >
                        {cmt.status === 'flagged'
                          ? 'Bị báo cáo'
                          : cmt.status === 'hidden'
                            ? 'Đã ẩn'
                            : 'Hiển thị'}
                      </span>
                    </div>
                    <p className="text-sm text-slate-700">{cmt.content}</p>
                  </div>

                  <div className="flex items-center gap-2 shrink-0">
                    {cmt.status !== 'approved' && (
                      <button
                        type="button"
                        onClick={() => onUpdateCommentStatus(cmt.id, 'approved')}
                        className="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-medium bg-emerald-700 text-white rounded-md hover:bg-emerald-800"
                      >
                        <Eye className="w-3.5 h-3.5" />
                        Hiển thị
                      </button>
                    )}
                    {cmt.status !== 'hidden' && (
                      <button
                        type="button"
                        onClick={() => onUpdateCommentStatus(cmt.id, 'hidden')}
                        className="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-medium border border-slate-300 rounded-md hover:bg-slate-100"
                      >
                        <EyeOff className="w-3.5 h-3.5" />
                        Ẩn
                      </button>
                    )}
                    <button
                      type="button"
                      onClick={() => onDeleteComment(cmt.id)}
                      className="p-1.5 text-slate-500 hover:text-red-700 border border-slate-200 rounded-md"
                      aria-label="Xóa bình luận"
                    >
                      <Trash2 className="w-3.5 h-3.5" />
                    </button>
                  </div>
                </div>
              ))}
            </div>
          </div>
        </div>
      )}

      {/* TAB 4: RBAC Users & Permission Matrix */}
      {activeTab === 'rbac' && (
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
          <div className="lg:col-span-6 bg-white border border-slate-200 rounded-xl p-6 space-y-4">
            <h3 className="text-base font-semibold text-slate-900">
              Danh sách phân quyền tài khoản ({usersList.length})
            </h3>
            <p className="text-xs text-slate-600">
              Admin có thể nâng hoặc hạ quyền của từng tài khoản đã đăng nhập hệ thống (đồng bộ trực tiếp với Firestore Security Rules).
            </p>
            {usersList.length === 0 ? (
              <p className="text-sm text-slate-500 py-4">
                Chưa ghi nhận tài khoản người dùng nào khác đăng nhập vào hệ thống.
              </p>
            ) : (
              <div className="divide-y divide-slate-200 border border-slate-200 rounded-xl">
                {usersList.map((u) => (
                  <div key={u.uid} className="p-4 flex items-center justify-between gap-3">
                    <div className="min-w-0">
                      <p className="text-sm font-medium text-slate-900 truncate">
                        {u.displayName}
                      </p>
                      <p className="text-xs font-mono text-slate-500 truncate">{u.uid}</p>
                    </div>
                    <select
                      aria-label={`Phân quyền cho ${u.displayName}`}
                      value={u.role}
                      onChange={(e) =>
                        onUpdateUserRole(u.uid, e.target.value as 'user' | 'admin')
                      }
                      className="px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900"
                    >
                      <option value="user">Người dùng (User)</option>
                      <option value="admin">Quản trị viên (Admin)</option>
                    </select>
                  </div>
                ))}
              </div>
            )}
          </div>

          <div className="lg:col-span-6 bg-white border border-slate-200 rounded-xl p-6 space-y-4">
            <h3 className="text-base font-semibold text-slate-900">
              Ma trận phân quyền hệ thống
            </h3>
            <div className="overflow-x-auto border border-slate-200 rounded-xl">
              <table className="w-full text-left border-collapse text-xs">
                <thead>
                  <tr className="bg-slate-50 border-b border-slate-200 text-slate-600">
                    <th className="py-3 px-4 font-semibold">Chức năng</th>
                    <th className="py-3 px-3 font-semibold text-center">Khách</th>
                    <th className="py-3 px-3 font-semibold text-center">Người dùng</th>
                    <th className="py-3 px-3 font-semibold text-center">Admin</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-200 text-slate-700">
                  {[
                    { name: 'Nghe & so sánh mẫu A/B', guest: true, user: true, admin: true },
                    { name: 'Tìm nhạc cụ bằng AI nhận diện', guest: true, user: true, admin: true },
                    { name: 'Tải file WAV & đánh giá sao', guest: true, user: true, admin: true },
                    { name: 'Bình luận & đóng góp mẫu mới', guest: false, user: true, admin: true },
                    { name: 'Duyệt / Sửa / Xóa kho nhạc cụ', guest: false, user: false, admin: true },
                    { name: 'Kiểm duyệt bình luận & phản hồi', guest: false, user: false, admin: true },
                    { name: 'Xem thống kê & phân quyền', guest: false, user: false, admin: true },
                  ].map((row) => (
                    <tr key={row.name}>
                      <td className="py-2.5 px-4 font-medium text-slate-900">{row.name}</td>
                      <td className="py-2.5 px-3 text-center">
                        {row.guest ? 'Có' : '—'}
                      </td>
                      <td className="py-2.5 px-3 text-center">
                        {row.user ? 'Có' : '—'}
                      </td>
                      <td className="py-2.5 px-3 text-center font-semibold text-amber-800">
                        {row.admin ? 'Có' : '—'}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </div>
        </div>
      )}
    </section>
  );
}
