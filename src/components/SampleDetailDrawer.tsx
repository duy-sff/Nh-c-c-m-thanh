import { useEffect, useState } from 'react';
import { Download, Flag, MessageSquare, Music2, Play, Square, Star, X } from 'lucide-react';
import type { QualityTag, SampleComment, SoundSample } from '../types.ts';
import { getInstrumentImage } from '../data/seedCatalog.ts';

interface SampleDetailDrawerProps {
  sample: SoundSample | null;
  comments: SampleComment[];
  activeSampleId: string | null;
  isPlaying: boolean;
  isSignedIn: boolean;
  onClose: () => void;
  onPlaySample: (sample: SoundSample) => void;
  onStopPlayback: () => void;
  onDownloadSample: (sample: SoundSample) => void;
  onSubmitComment: (payload: {
    sampleId: string;
    rating: number;
    qualityTag: QualityTag;
    content: string;
  }) => Promise<void>;
  onFlagComment: (commentId: string) => Promise<void>;
  onRequestSignIn: () => void;
}

const QUALITY_TAGS: QualityTag[] = [
  'Chuẩn phòng thu',
  'Ấm & tự nhiên',
  'Rõ nét',
  'Có tạp âm nhẹ',
];

function toFriendlyErrorMessage(err: unknown): string {
  const raw = err instanceof Error ? err.message : String(err || '');
  if (raw.includes('Missing or insufficient permissions') || raw.includes('permission-denied')) {
    return 'Tài khoản hiện tại (hoặc tài khoản Khách) chưa có quyền ghi đánh giá. Vui lòng đăng nhập bằng Email, Google hoặc GitHub để đánh giá.';
  }
  if (raw.trim().startsWith('{')) {
    try {
      const parsed = JSON.parse(raw) as { error?: string };
      if (parsed.error) return `Không thể gửi đánh giá: ${parsed.error}`;
    } catch {
      // fall through
    }
  }
  return raw || 'Không thể gửi đánh giá lúc này.';
}

export function SampleDetailDrawer({
  sample,
  comments,
  activeSampleId,
  isPlaying,
  isSignedIn,
  onClose,
  onPlaySample,
  onStopPlayback,
  onDownloadSample,
  onSubmitComment,
  onFlagComment,
  onRequestSignIn,
}: SampleDetailDrawerProps) {
  const [rating, setRating] = useState(5);
  const [qualityTag, setQualityTag] = useState<QualityTag>('Chuẩn phòng thu');
  const [content, setContent] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [imgFailed, setImgFailed] = useState(false);
  const [statusNote, setStatusNote] = useState<{ text: string; isError: boolean } | null>(null);

  useEffect(() => {
    setStatusNote(null);
    setContent('');
    setRating(5);
    setImgFailed(false);
  }, [sample?.id]);

  if (!sample) return null;

  const isCurrent = activeSampleId === sample.id && isPlaying;
  const sampleComments = comments.filter(
    (c) => c.sampleId === sample.id && c.status !== 'hidden'
  );
  const realRatingCount = sampleComments.length;
  const realRatingSum = sampleComments.reduce((sum, c) => sum + c.rating, 0);
  const avgRating =
    realRatingCount > 0 ? (realRatingSum / realRatingCount).toFixed(1) : '—';

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!isSignedIn) {
      onRequestSignIn();
      return;
    }
    if (!content.trim()) return;
    setSubmitting(true);
    setStatusNote(null);
    try {
      await onSubmitComment({
        sampleId: sample.id,
        rating,
        qualityTag,
        content: content.trim(),
      });
      setContent('');
      setStatusNote({
        text: 'Đã đăng bình luận và đánh giá chất lượng âm thanh.',
        isError: false,
      });
    } catch (err) {
      setStatusNote({
        text: toFriendlyErrorMessage(err),
        isError: true,
      });
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div
      className="fixed inset-0 z-50 bg-slate-900/50 flex justify-end"
      role="dialog"
      aria-modal="true"
      aria-labelledby="drawer-sample-title"
    >
      <div className="w-full max-w-xl bg-white h-full overflow-y-auto border-l border-slate-200 flex flex-col">
        {/* Header */}
        <div className="sticky top-0 z-10 bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between gap-4">
          <div className="min-w-0">
            <h2 id="drawer-sample-title" className="text-lg font-semibold text-slate-900 truncate">
              {sample.title}
            </h2>
            <p className="text-xs text-slate-500">
              {sample.instrumentName} · Họ {sample.family} · Cao độ {sample.pitch}
            </p>
          </div>
          <button
            type="button"
            onClick={onClose}
            aria-label="Đóng chi tiết mẫu"
            className="p-2 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition-colors"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        <div className="p-6 space-y-6 flex-1">
          {/* Instrument visual */}
          <div className="relative aspect-[16/9] rounded-xl overflow-hidden bg-slate-900 border border-slate-200">
            {!imgFailed ? (
              <img
                src={getInstrumentImage(sample.instrumentName, sample.family)}
                alt={`${sample.instrumentName} thuộc họ ${sample.family}`}
                referrerPolicy="no-referrer"
                onError={() => setImgFailed(true)}
                className="w-full h-full object-cover"
              />
            ) : (
              <div className="w-full h-full flex flex-col items-center justify-center text-slate-300 gap-2">
                <Music2 className="w-8 h-8" />
                <span className="text-sm font-medium">{sample.instrumentName}</span>
              </div>
            )}
            <div className="absolute inset-0 bg-gradient-to-t from-black/75 via-black/25 to-transparent flex items-end p-4">
              <div className="text-white space-y-0.5">
                <p className="text-sm font-semibold">{sample.instrumentName}</p>
                <p className="text-xs text-slate-200 font-mono tabular-nums">
                  {sample.pitch} ({sample.frequencyHz.toFixed(1)} Hz) · {sample.durationSec.toFixed(1)} giây
                </p>
              </div>
            </div>
          </div>

          {/* Primary audio & download actions */}
          <div className="flex flex-wrap items-center gap-3">
            {isCurrent ? (
              <button
                type="button"
                onClick={onStopPlayback}
                className="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-medium bg-slate-900 text-white rounded-lg hover:bg-slate-800 transition-colors"
              >
                <Square className="w-4 h-4" />
                Dừng: {sample.title}
              </button>
            ) : (
              <button
                type="button"
                onClick={() => onPlaySample(sample)}
                className="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-medium bg-amber-700 text-white rounded-lg hover:bg-amber-800 transition-colors"
              >
                <Play className="w-4 h-4" />
                Phát: {sample.title}
              </button>
            )}

            <button
              type="button"
              onClick={() => onDownloadSample(sample)}
              className="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium bg-white border border-slate-300 text-slate-900 rounded-lg hover:bg-slate-100 transition-colors whitespace-nowrap"
            >
              <Download className="w-4 h-4" />
              Tải file WAV
            </button>
          </div>

          {/* Source & license details */}
          <div className="border-y border-slate-200 py-4 grid grid-cols-2 gap-4 text-sm">
            <div>
              <span className="text-xs text-slate-500 block">Nguồn thu âm</span>
              <span className="text-slate-900 font-medium">{sample.source}</span>
            </div>
            <div>
              <span className="text-xs text-slate-500 block">Giấy phép sử dụng</span>
              <span className="text-slate-900 font-medium">{sample.license}</span>
            </div>
            <div>
              <span className="text-xs text-slate-500 block">Lượt nghe / Lượt tải</span>
              <span className="font-mono tabular-nums text-slate-900">
                {sample.playCount} nghe · {sample.downloadCount} tải
              </span>
            </div>
            <div>
              <span className="text-xs text-slate-500 block">Chất lượng trung bình</span>
              <span className="font-mono tabular-nums text-slate-900">
                {realRatingCount > 0
                  ? `${avgRating} / 5 (${realRatingCount} đánh giá)`
                  : 'Chưa có đánh giá (0)'}
              </span>
            </div>
          </div>

          {/* Rating & Comment Form */}
          <form onSubmit={handleSubmit} className="space-y-4">
            <h3 className="text-base font-semibold text-slate-900">
              Đánh giá chất lượng âm thanh &amp; Bình luận
            </h3>

            <div className="flex flex-wrap items-center justify-between gap-4">
              <div className="flex items-center gap-1" role="radiogroup" aria-label="Chọn số sao chất lượng">
                {[1, 2, 3, 4, 5].map((star) => (
                  <button
                    key={star}
                    type="button"
                    onClick={() => setRating(star)}
                    aria-label={`${star} sao`}
                    aria-pressed={rating === star}
                    className="p-1.5 rounded-md hover:bg-slate-100 transition-colors"
                  >
                    <Star
                      className={`w-5 h-5 ${
                        star <= rating ? 'fill-amber-500 text-amber-500' : 'text-slate-300'
                      }`}
                    />
                  </button>
                ))}
                <span className="ml-2 text-xs font-mono text-slate-600 tabular-nums">{rating}/5 sao</span>
              </div>

              <select
                aria-label="Nhãn nhận xét chất lượng âm thanh"
                value={qualityTag}
                onChange={(e) => setQualityTag(e.target.value as QualityTag)}
                className="px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900"
              >
                {QUALITY_TAGS.map((tag) => (
                  <option key={tag} value={tag}>
                    {tag}
                  </option>
                ))}
              </select>
            </div>

            <div>
              <textarea
                rows={3}
                maxLength={500}
                required
                value={content}
                onChange={(e) => setContent(e.target.value)}
                placeholder={
                  isSignedIn
                    ? 'Chia sẻ nhận xét về độ sạch tạp âm, độ ngân, độ chuẩn cao độ...'
                    : 'Đăng nhập tài khoản (Email / Google / GitHub) để gửi bình luận và đánh giá...'
                }
                className="w-full px-3 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-900"
              />
            </div>

            {statusNote && (
              <p
                role={statusNote.isError ? 'alert' : 'status'}
                className={`text-xs px-3 py-2 rounded-lg border ${
                  statusNote.isError
                    ? 'text-red-800 bg-red-50 border-red-200'
                    : 'text-emerald-900 bg-emerald-50 border-emerald-200'
                }`}
              >
                {statusNote.text}
              </p>
            )}

            <div className="flex justify-end">
              {isSignedIn ? (
                <button
                  type="submit"
                  disabled={submitting}
                  className="px-4 py-2 text-sm font-medium bg-slate-900 text-white rounded-lg hover:bg-slate-800 disabled:opacity-50 transition-colors"
                >
                  {submitting ? 'Đang gửi...' : 'Gửi đánh giá'}
                </button>
              ) : (
                <button
                  type="button"
                  onClick={onRequestSignIn}
                  className="px-4 py-2 text-sm font-medium bg-slate-900 text-white rounded-lg hover:bg-slate-800 transition-colors"
                >
                  Đăng nhập để đánh giá
                </button>
              )}
            </div>
          </form>

          {/* Comment List */}
          <div className="space-y-3 pt-2 border-t border-slate-200">
            <h4 className="text-sm font-semibold text-slate-900 flex items-center gap-2">
              <MessageSquare className="w-4 h-4 text-slate-500" />
              Bình luận từ cộng đồng ({sampleComments.length})
            </h4>

            {sampleComments.length === 0 ? (
              <p className="text-sm text-slate-500 py-4">
                Chưa có bình luận nào cho mẫu âm thanh này.
              </p>
            ) : (
              <div className="divide-y divide-slate-200">
                {sampleComments.map((comment) => (
                  <div key={comment.id} className="py-3.5 space-y-1.5">
                    <div className="flex items-center justify-between gap-2">
                      <div className="flex items-center gap-2 text-xs">
                        <span className="font-semibold text-slate-900">{comment.authorName}</span>
                        <span className="text-slate-400">·</span>
                        <span className="font-mono text-amber-700">{comment.rating}/5 sao</span>
                        <span className="text-slate-400">·</span>
                        <span className="text-slate-600">{comment.qualityTag}</span>
                      </div>

                      {isSignedIn && comment.status === 'approved' && (
                        <button
                          type="button"
                          onClick={() => onFlagComment(comment.id)}
                          className="text-xs text-slate-400 hover:text-red-700 inline-flex items-center gap-1"
                          title="Báo cáo bình luận cần kiểm duyệt"
                        >
                          <Flag className="w-3 h-3" />
                          Báo cáo
                        </button>
                      )}
                      {comment.status === 'flagged' && (
                        <span className="text-xs text-amber-700 font-medium">Đang chờ duyệt</span>
                      )}
                    </div>
                    <p className="text-sm text-slate-700 leading-relaxed">{comment.content}</p>
                  </div>
                ))}
              </div>
            )}
          </div>
        </div>
      </div>
    </div>
  );
}
