import { useState } from 'react';
import { CheckCircle2, Clock, Upload, XCircle } from 'lucide-react';
import type { InstrumentFamily, SoundSample } from '../types.ts';
import { INSTRUMENT_FAMILIES } from '../data/seedCatalog.ts';

interface ContributeSamplePanelProps {
  isSignedIn: boolean;
  isAdmin: boolean;
  userSamples: SoundSample[];
  onRequestSignIn: () => void;
  onCreateSample: (payload: {
    title: string;
    instrumentName: string;
    family: InstrumentFamily;
    pitch: string;
    frequencyHz: number;
    durationSec: number;
    audioUrl: string;
    source: string;
    license: string;
  }) => Promise<void>;
}

const PITCH_FREQUENCIES: Record<string, number> = {
  C3: 130.81,
  D3: 146.83,
  G3: 196.0,
  A3: 220.0,
  C4: 261.63,
  D4: 293.66,
  E4: 329.63,
  G4: 392.0,
  A4: 440.0,
  Bb4: 466.16,
  C5: 523.25,
  D5: 587.33,
  E5: 659.25,
};

export function ContributeSamplePanel({
  isSignedIn,
  isAdmin,
  userSamples,
  onRequestSignIn,
  onCreateSample,
}: ContributeSamplePanelProps) {
  const [title, setTitle] = useState('');
  const [instrumentName, setInstrumentName] = useState('');
  const [family, setFamily] = useState<InstrumentFamily>('Dây');
  const [pitch, setPitch] = useState('C4');
  const [durationSec, setDurationSec] = useState(2.5);
  const [source, setSource] = useState('');
  const [license, setLicense] = useState('CC BY 4.0');
  const [uploadedAudioUrl, setUploadedAudioUrl] = useState<string | null>(null);
  const [uploadedFileName, setUploadedFileName] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [feedbackMsg, setFeedbackMsg] = useState<string | null>(null);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);

  const handleAudioFileUpload = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;
    setErrorMsg(null);

    const reader = new FileReader();
    reader.onload = async () => {
      try {
        const base64Data = typeof reader.result === 'string' ? reader.result : '';
        const resp = await fetch('/api/audio/upload', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            base64Data,
            mimeType: file.type || 'audio/wav',
            fileName: file.name,
          }),
        });
        const data = await resp.json();
        if (!resp.ok) throw new Error(data.error || 'Tải tệp lên thất bại.');
        setUploadedAudioUrl(data.audioUrl);
        setUploadedFileName(file.name);
      } catch (err) {
        setErrorMsg(err instanceof Error ? err.message : 'Lỗi tải tệp âm thanh.');
      }
    };
    reader.readAsDataURL(file);
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!isSignedIn) {
      onRequestSignIn();
      return;
    }

    setSubmitting(true);
    setFeedbackMsg(null);
    setErrorMsg(null);

    try {
      const freq = PITCH_FREQUENCIES[pitch] || 261.63;
      const slug = `${family}-${pitch}-${Date.now().toString(36)}`;
      const fallbackUrl = `/api/audio/${encodeURIComponent(slug)}?family=${encodeURIComponent(
        family
      )}&freq=${freq}&dur=${durationSec}&variant=1`;

      await onCreateSample({
        title: title.trim(),
        instrumentName: instrumentName.trim(),
        family,
        pitch,
        frequencyHz: freq,
        durationSec,
        audioUrl: uploadedAudioUrl || fallbackUrl,
        source: source.trim(),
        license,
      });

      setTitle('');
      setInstrumentName('');
      setSource('');
      setUploadedAudioUrl(null);
      setUploadedFileName(null);
      setFeedbackMsg(
        isAdmin
          ? 'Đã thêm mẫu mới và công bố trực tiếp lên kho âm thanh.'
          : 'Đã gửi mẫu âm thanh mới. Mẫu đang ở trạng thái chờ quản trị viên kiểm duyệt.'
      );
    } catch (err) {
      setErrorMsg(err instanceof Error ? err.message : 'Không thể gửi mẫu đóng góp.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <section
      aria-labelledby="contribute-heading"
      className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start"
    >
      <div className="lg:col-span-7 bg-white border border-slate-200 rounded-xl p-6 space-y-5">
        <div className="border-b border-slate-200 pb-4">
          <h2 id="contribute-heading" className="text-xl font-semibold text-slate-900">
            Đóng góp âm mẫu nhạc cụ vào kho
          </h2>
          <p className="text-sm text-slate-600 mt-1">
            Người dùng đã đăng nhập có thể tải lên tệp âm thanh mới. Mẫu đóng góp sẽ qua hàng đợi kiểm duyệt của quản trị viên trước khi công bố rộng rãi.
          </p>
        </div>

        {!isSignedIn ? (
          <div className="border border-slate-200 bg-slate-50 rounded-xl p-6 text-center space-y-3">
            <p className="text-sm text-slate-700">
              Vui lòng đăng nhập bằng tài khoản Google để tải lên mẫu âm thanh và theo dõi trạng thái kiểm duyệt.
            </p>
            <button
              type="button"
              onClick={onRequestSignIn}
              className="px-4 py-2 text-sm font-medium bg-slate-900 text-white rounded-lg hover:bg-slate-800 transition-colors"
            >
              Đăng nhập Google
            </button>
          </div>
        ) : (
          <form onSubmit={handleSubmit} className="space-y-4">
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label htmlFor="contrib-title" className="block text-xs font-semibold text-slate-700 mb-1">
                  Tên mẫu (ví dụ: Đàn Nguyệt G4 #01)
                </label>
                <input
                  id="contrib-title"
                  type="text"
                  required
                  maxLength={100}
                  value={title}
                  onChange={(e) => setTitle(e.target.value)}
                  placeholder="Guitar Nylon E4 #05"
                  className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
                />
              </div>

              <div>
                <label htmlFor="contrib-instrument" className="block text-xs font-semibold text-slate-700 mb-1">
                  Tên nhạc cụ
                </label>
                <input
                  id="contrib-instrument"
                  type="text"
                  required
                  maxLength={80}
                  value={instrumentName}
                  onChange={(e) => setInstrumentName(e.target.value)}
                  placeholder="Guitar Cổ điển"
                  className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
                />
              </div>

              <div>
                <label htmlFor="contrib-family" className="block text-xs font-semibold text-slate-700 mb-1">
                  Họ nhạc cụ
                </label>
                <select
                  id="contrib-family"
                  value={family}
                  onChange={(e) => setFamily(e.target.value as InstrumentFamily)}
                  className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
                >
                  {INSTRUMENT_FAMILIES.map((f) => (
                    <option key={f} value={f}>
                      {f}
                    </option>
                  ))}
                </select>
              </div>

              <div className="grid grid-cols-2 gap-3">
                <div>
                  <label htmlFor="contrib-pitch" className="block text-xs font-semibold text-slate-700 mb-1">
                    Cao độ
                  </label>
                  <select
                    id="contrib-pitch"
                    value={pitch}
                    onChange={(e) => setPitch(e.target.value)}
                    className="w-full px-3 py-2 text-sm font-mono bg-white border border-slate-300 rounded-lg"
                  >
                    {Object.keys(PITCH_FREQUENCIES).map((p) => (
                      <option key={p} value={p}>
                        {p}
                      </option>
                    ))}
                  </select>
                </div>

                <div>
                  <label htmlFor="contrib-dur" className="block text-xs font-semibold text-slate-700 mb-1">
                    Thời lượng (s)
                  </label>
                  <input
                    id="contrib-dur"
                    type="number"
                    step="0.1"
                    min="0.5"
                    max="15"
                    value={durationSec}
                    onChange={(e) => setDurationSec(Number(e.target.value))}
                    className="w-full px-3 py-2 text-sm font-mono bg-white border border-slate-300 rounded-lg"
                  />
                </div>
              </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label htmlFor="contrib-source" className="block text-xs font-semibold text-slate-700 mb-1">
                  Nguồn thu âm / Thiết bị
                </label>
                <input
                  id="contrib-source"
                  type="text"
                  required
                  maxLength={150}
                  value={source}
                  onChange={(e) => setSource(e.target.value)}
                  placeholder="Thu tại nhà bằng micro Zoom H4n"
                  className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
                />
              </div>

              <div>
                <label htmlFor="contrib-license" className="block text-xs font-semibold text-slate-700 mb-1">
                  Giấy phép chia sẻ
                </label>
                <select
                  id="contrib-license"
                  value={license}
                  onChange={(e) => setLicense(e.target.value)}
                  className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
                >
                  <option value="CC BY 4.0">CC BY 4.0</option>
                  <option value="CC0 1.0 Public Domain">CC0 1.0 Public Domain</option>
                  <option value="Studio Royalty-Free">Studio Royalty-Free</option>
                </select>
              </div>
            </div>

            <div className="border border-slate-200 rounded-lg p-4 bg-slate-50/70 space-y-2">
              <label htmlFor="contrib-file" className="block text-xs font-semibold text-slate-700">
                Tải tệp âm thanh gốc (tùy chọn — nếu bỏ trống hệ thống tạo âm chuẩn theo cao độ)
              </label>
              <input
                id="contrib-file"
                type="file"
                accept="audio/*"
                onChange={handleAudioFileUpload}
                className="block w-full text-xs text-slate-700 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border file:border-slate-300 file:bg-white file:text-slate-900"
              />
              {uploadedFileName && (
                <p className="text-xs text-emerald-700 font-medium">
                  Đã tải lên tệp: {uploadedFileName}
                </p>
              )}
            </div>

            {feedbackMsg && (
              <div className="px-4 py-2.5 bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm rounded-lg">
                {feedbackMsg}
              </div>
            )}
            {errorMsg && (
              <div className="px-4 py-2.5 bg-red-50 border border-red-200 text-red-900 text-sm rounded-lg">
                {errorMsg}
              </div>
            )}

            <button
              type="submit"
              disabled={submitting}
              className="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-medium bg-amber-700 text-white rounded-lg hover:bg-amber-800 disabled:opacity-50 transition-colors"
            >
              <Upload className="w-4 h-4" />
              {submitting ? 'Đang lưu mẫu...' : isAdmin ? 'Thêm & Công bố mẫu' : 'Gửi mẫu chờ kiểm duyệt'}
            </button>
          </form>
        )}
      </div>

      {/* User's contributed samples & status */}
      <div className="lg:col-span-5 bg-white border border-slate-200 rounded-xl p-6 space-y-4">
        <h3 className="text-base font-semibold text-slate-900">
          Mẫu bạn đã đóng góp ({userSamples.length})
        </h3>

        {userSamples.length === 0 ? (
          <p className="text-sm text-slate-500">
            Bạn chưa đóng góp mẫu âm thanh nào. Các mẫu gửi lên sẽ hiển thị trạng thái kiểm duyệt tại đây.
          </p>
        ) : (
          <div className="divide-y divide-slate-200">
            {userSamples.map((s) => (
              <div key={s.id} className="py-3 flex items-center justify-between gap-3">
                <div className="min-w-0">
                  <p className="text-sm font-medium text-slate-900 truncate">{s.title}</p>
                  <p className="text-xs text-slate-500">
                    {s.instrumentName} · {s.family} · {s.pitch}
                  </p>
                </div>
                <div className="shrink-0 flex items-center gap-1.5 text-xs font-medium">
                  {s.status === 'published' && (
                    <span className="inline-flex items-center gap-1 text-emerald-700">
                      <CheckCircle2 className="w-3.5 h-3.5" />
                      Đã công bố
                    </span>
                  )}
                  {s.status === 'pending' && (
                    <span className="inline-flex items-center gap-1 text-amber-700">
                      <Clock className="w-3.5 h-3.5" />
                      Chờ duyệt
                    </span>
                  )}
                  {(s.status === 'rejected' || s.status === 'unpublished') && (
                    <span className="inline-flex items-center gap-1 text-slate-500">
                      <XCircle className="w-3.5 h-3.5" />
                      {s.status === 'rejected' ? 'Từ chối' : 'Đã gỡ'}
                    </span>
                  )}
                </div>
              </div>
            ))}
          </div>
        )}
      </div>
    </section>
  );
}
