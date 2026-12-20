import { useMemo, useRef, useState } from 'react';
import {
  ArrowRightLeft,
  FileMusic,
  Play,
  Square,
  Trash2,
  Upload,
  Volume2,
} from 'lucide-react';
import type { SoundSample } from '../types.ts';
import { SampleRepository } from '../Models/SampleRepository.ts';
import { AudioClassifierService } from '../Services/AudioClassifierService.ts';

export type CompareSourceMode = 'upload' | 'library';

export interface ExternalCompareFile {
  sample: SoundSample;
  fileSizeBytes: number;
  mimeType: string;
}

interface ABComparePanelProps {
  samples: SoundSample[];
  sampleAId: string;
  sampleBId: string;
  modeA: CompareSourceMode;
  modeB: CompareSourceMode;
  externalA: ExternalCompareFile | null;
  externalB: ExternalCompareFile | null;
  onModeAChange: (mode: CompareSourceMode) => void;
  onModeBChange: (mode: CompareSourceMode) => void;
  onSelectA: (id: string) => void;
  onSelectB: (id: string) => void;
  onUploadExternalA: (file: ExternalCompareFile | null) => void;
  onUploadExternalB: (file: ExternalCompareFile | null) => void;
  activeSampleId: string | null;
  isPlaying: boolean;
  compareSequenceState: 'idle' | 'playing-a' | 'pause-gap' | 'playing-b';
  onPlaySample: (sample: SoundSample) => void;
  onStopPlayback: () => void;
  onPlaySequentialAB: () => void;
}

const MAX_UPLOAD_BYTES = 15 * 1024 * 1024;

function formatBytes(bytes: number): string {
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
  return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

export function ABComparePanel({
  samples,
  sampleAId,
  sampleBId,
  modeA,
  modeB,
  externalA,
  externalB,
  onModeAChange,
  onModeBChange,
  onSelectA,
  onSelectB,
  onUploadExternalA,
  onUploadExternalB,
  activeSampleId,
  isPlaying,
  compareSequenceState,
  onPlaySample,
  onStopPlayback,
  onPlaySequentialAB,
}: ABComparePanelProps) {
  const inputARef = useRef<HTMLInputElement | null>(null);
  const inputBRef = useRef<HTMLInputElement | null>(null);
  const [uploadErrors, setUploadErrors] = useState<{ A?: string; B?: string }>({});
  const [draggingSlot, setDraggingSlot] = useState<'A' | 'B' | null>(null);

  const groupedSamples = useMemo(() => SampleRepository.groupByInstrument(samples), [samples]);

  const libSampleA = samples.find((s) => s.id === sampleAId) ?? samples[0] ?? null;
  const libSampleB = samples.find((s) => s.id === sampleBId) ?? samples[1] ?? samples[0] ?? null;

  const resolvedA = modeA === 'upload' ? externalA?.sample ?? null : libSampleA;
  const resolvedB = modeB === 'upload' ? externalB?.sample ?? null : libSampleB;

  const isRunningSequence = compareSequenceState !== 'idle';
  const canRunSequence = Boolean(resolvedA && resolvedB);

  const handleFileChosen = async (slot: 'A' | 'B', file: File | undefined) => {
    if (!file) return;
    setUploadErrors((prev) => ({ ...prev, [slot]: undefined }));

    if (!file.type.startsWith('audio/') && !/\.(wav|mp3|ogg|webm|m4a|flac|aac)$/i.test(file.name)) {
      setUploadErrors((prev) => ({
        ...prev,
        [slot]: `Tệp "${file.name}" không phải định dạng âm thanh hợp lệ (hỗ trợ WAV, MP3, OGG, WEBM, M4A, FLAC).`,
      }));
      return;
    }

    if (file.size > MAX_UPLOAD_BYTES) {
      setUploadErrors((prev) => ({
        ...prev,
        [slot]: `Tệp "${file.name}" có dung lượng ${formatBytes(file.size)}, vượt quá giới hạn tối đa 15 MB.`,
      }));
      return;
    }

    const previous = slot === 'A' ? externalA : externalB;
    if (previous?.sample.audioUrl.startsWith('blob:')) {
      URL.revokeObjectURL(previous.sample.audioUrl);
    }

    const objectUrl = URL.createObjectURL(file);
    const durationSec = await AudioClassifierService.readAudioDuration(objectUrl);

    const extSample: SoundSample = {
      id: `ext-compare-${slot.toLowerCase()}-${Date.now()}`,
      title: file.name,
      instrumentName: 'Tệp ngoài tải lên',
      family: 'Dây',
      pitch: 'Tự do',
      frequencyHz: 0,
      durationSec,
      audioUrl: objectUrl,
      source: 'Tải lên từ thiết bị cá nhân (chỉ phát cục bộ trên trình duyệt)',
      license: 'Tệp cá nhân',
      status: 'published',
      uploaderId: 'local',
      uploaderName: 'Bạn',
      playCount: 0,
      downloadCount: 0,
      ratingSum: 0,
      ratingCount: 0,
      indexed: false,
    };

    const payload: ExternalCompareFile = {
      sample: extSample,
      fileSizeBytes: file.size,
      mimeType: file.type || 'audio/wav',
    };

    if (slot === 'A') {
      onUploadExternalA(payload);
    } else {
      onUploadExternalB(payload);
    }
  };

  const handleClearExternal = (slot: 'A' | 'B') => {
    const previous = slot === 'A' ? externalA : externalB;
    if (previous && activeSampleId === previous.sample.id && isPlaying) {
      onStopPlayback();
    }
    if (previous?.sample.audioUrl.startsWith('blob:')) {
      URL.revokeObjectURL(previous.sample.audioUrl);
    }
    if (slot === 'A') {
      onUploadExternalA(null);
      if (inputARef.current) inputARef.current.value = '';
    } else {
      onUploadExternalB(null);
      if (inputBRef.current) inputBRef.current.value = '';
    }
    setUploadErrors((prev) => ({ ...prev, [slot]: undefined }));
  };

  const slotConfigs = [
    {
      slot: 'A' as const,
      label: 'Mẫu A',
      subtitle: 'Tệp ngoài hoặc mẫu cần đối chiếu',
      mode: modeA,
      onModeChange: onModeAChange,
      external: externalA,
      libSelectedId: libSampleA?.id || sampleAId,
      onSelectLib: onSelectA,
      resolved: resolvedA,
      inputRef: inputARef,
    },
    {
      slot: 'B' as const,
      label: 'Mẫu B',
      subtitle: 'Mẫu tham chiếu từ kho hoặc tệp ngoài',
      mode: modeB,
      onModeChange: onModeBChange,
      external: externalB,
      libSelectedId: libSampleB?.id || sampleBId,
      onSelectLib: onSelectB,
      resolved: resolvedB,
      inputRef: inputBRef,
    },
  ];

  return (
    <section
      aria-labelledby="ab-compare-heading"
      className="bg-white border border-slate-200 rounded-xl p-6 space-y-6"
    >
      <div className="flex flex-col md:flex-row md:items-center md:justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h2 id="ab-compare-heading" className="text-xl font-semibold text-slate-900">
            Bộ so sánh 2 âm mẫu (Mẫu A và Mẫu B)
          </h2>
          <p className="text-sm text-slate-600 mt-1">
            Đẩy tệp âm thanh từ thiết bị ngoài vào một ô và chọn mẫu tham chiếu từ kho ở ô còn lại (hoặc tùy ý chuyển nguồn cả hai ô) để nghe trực tiếp và phát nối tiếp.
          </p>
        </div>

        <div className="flex flex-col items-start md:items-end gap-1.5 shrink-0">
          {isRunningSequence ? (
            <button
              type="button"
              onClick={onStopPlayback}
              className="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors whitespace-nowrap shrink-0"
            >
              <Square className="w-4 h-4" />
              Dừng phát nối tiếp
            </button>
          ) : (
            <button
              type="button"
              onClick={onPlaySequentialAB}
              disabled={!canRunSequence}
              className="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium bg-amber-700 text-white rounded-lg hover:bg-amber-800 disabled:opacity-45 disabled:cursor-not-allowed transition-colors whitespace-nowrap shrink-0"
            >
              <ArrowRightLeft className="w-4 h-4" />
              Phát nối tiếp A → B
            </button>
          )}
          {!canRunSequence && !isRunningSequence && (
            <span className="text-xs text-slate-500">
              Cần đủ cả Mẫu A và Mẫu B để phát nối tiếp
            </span>
          )}
        </div>
      </div>

      {/* Live sequential status text */}
      {isRunningSequence && (
        <div
          role="status"
          aria-live="polite"
          className="flex items-center gap-2 px-4 py-2.5 bg-amber-50 border border-amber-200 rounded-lg text-sm text-amber-900"
        >
          <Volume2 className="w-4 h-4 shrink-0 text-amber-700" />
          <span>
            {compareSequenceState === 'playing-a' && resolvedA
              ? `Đang phát Mẫu A: ${resolvedA.title}`
              : compareSequenceState === 'pause-gap'
                ? 'Chuyển nhịp 0.35s sang Mẫu B...'
                : resolvedB
                  ? `Đang phát Mẫu B: ${resolvedB.title}`
                  : 'Đang phát nối tiếp...'}
          </span>
        </div>
      )}

      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        {slotConfigs.map((cfg) => {
          const isCurrent = Boolean(cfg.resolved && activeSampleId === cfg.resolved.id && isPlaying);
          const avgRating =
            cfg.resolved && cfg.resolved.ratingCount > 0
              ? (cfg.resolved.ratingSum / cfg.resolved.ratingCount).toFixed(1)
              : 'Chưa có';
          const isDragging = draggingSlot === cfg.slot;
          const slotErr = uploadErrors[cfg.slot];

          return (
            <div
              key={cfg.slot}
              className={`border rounded-xl p-5 space-y-4 transition-colors flex flex-col justify-between ${
                isCurrent ? 'border-amber-600 bg-amber-50/30' : 'border-slate-200 bg-slate-50/50'
              }`}
            >
              <div className="space-y-4">
                <div className="flex flex-wrap items-start justify-between gap-2">
                  <div>
                    <h3 className="text-base font-semibold text-slate-900">{cfg.label}</h3>
                    <p className="text-xs text-slate-500">{cfg.subtitle}</p>
                  </div>

                  {/* Source Mode Toggle: Upload vs Library */}
                  <div
                    role="group"
                    aria-label={`Chọn nguồn cho ${cfg.label}`}
                    className="inline-flex p-1 bg-slate-200/70 rounded-lg text-xs"
                  >
                    <button
                      type="button"
                      onClick={() => cfg.onModeChange('upload')}
                      className={`inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md font-medium transition-colors whitespace-nowrap ${
                        cfg.mode === 'upload'
                          ? 'bg-white text-slate-900 shadow-sm'
                          : 'text-slate-600 hover:text-slate-900'
                      }`}
                    >
                      <Upload className="w-3.5 h-3.5" />
                      Tải tệp ngoài
                    </button>
                    <button
                      type="button"
                      onClick={() => cfg.onModeChange('library')}
                      className={`inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md font-medium transition-colors whitespace-nowrap ${
                        cfg.mode === 'library'
                          ? 'bg-white text-slate-900 shadow-sm'
                          : 'text-slate-600 hover:text-slate-900'
                      }`}
                    >
                      <FileMusic className="w-3.5 h-3.5" />
                      Từ kho mẫu
                    </button>
                  </div>
                </div>

                {/* MODE 1: EXTERNAL AUDIO FILE UPLOAD */}
                {cfg.mode === 'upload' ? (
                  <div className="space-y-3">
                    <div
                      onDragOver={(e) => {
                        e.preventDefault();
                        setDraggingSlot(cfg.slot);
                      }}
                      onDragLeave={() => setDraggingSlot(null)}
                      onDrop={(e) => {
                        e.preventDefault();
                        setDraggingSlot(null);
                        const dropped = e.dataTransfer.files?.[0];
                        handleFileChosen(cfg.slot, dropped);
                      }}
                      className={`border-2 border-dashed rounded-xl p-5 text-center transition-colors ${
                        isDragging
                          ? 'border-amber-600 bg-amber-50'
                          : cfg.external
                            ? 'border-slate-300 bg-white'
                            : 'border-slate-300 bg-white hover:border-amber-600'
                      }`}
                    >
                      <input
                        ref={cfg.inputRef}
                        id={`compare-upload-${cfg.slot}`}
                        type="file"
                        accept="audio/*"
                        onChange={(e) => handleFileChosen(cfg.slot, e.target.files?.[0])}
                        className="sr-only"
                      />

                      {!cfg.external ? (
                        <div className="space-y-2">
                          <Upload className="w-7 h-7 text-amber-700 mx-auto" />
                          <p className="text-sm font-medium text-slate-900">
                            Kéo thả tệp âm thanh vào đây hoặc chọn từ máy
                          </p>
                          <p className="text-xs text-slate-500">
                            Hỗ trợ WAV, MP3, OGG, WEBM, M4A, FLAC (tối đa 15 MB). Tệp được phát trực tiếp trên trình duyệt.
                          </p>
                          <div className="pt-1">
                            <button
                              type="button"
                              onClick={() => cfg.inputRef.current?.click()}
                              className="inline-flex items-center gap-2 px-4 py-2 text-xs font-medium bg-slate-900 text-white rounded-lg hover:bg-slate-800 transition-colors"
                            >
                              <Upload className="w-3.5 h-3.5" />
                              Chọn tệp âm thanh cho {cfg.label}
                            </button>
                          </div>
                        </div>
                      ) : (
                        <div className="text-left space-y-2.5">
                          <div className="flex items-start justify-between gap-3">
                            <div className="min-w-0">
                              <p className="text-xs font-medium text-amber-800">
                                Tệp ngoài đã sẵn sàng
                              </p>
                              <p
                                className="text-sm font-semibold text-slate-900 truncate"
                                title={cfg.external.sample.title}
                              >
                                {cfg.external.sample.title}
                              </p>
                            </div>
                            <button
                              type="button"
                              onClick={() => handleClearExternal(cfg.slot)}
                              aria-label={`Xóa tệp ngoài ở ${cfg.label}`}
                              className="p-1.5 text-slate-500 hover:text-red-700 border border-slate-200 rounded-lg hover:border-red-200 shrink-0"
                            >
                              <Trash2 className="w-4 h-4" />
                            </button>
                          </div>

                          <div className="grid grid-cols-3 gap-2 text-xs text-slate-600 pt-1 border-t border-slate-100">
                            <div>
                              <span className="text-slate-400 block">Thời lượng</span>
                              <span className="font-mono font-medium text-slate-900 tabular-nums">
                                {cfg.external.sample.durationSec.toFixed(2)}s
                              </span>
                            </div>
                            <div>
                              <span className="text-slate-400 block">Dung lượng</span>
                              <span className="font-mono font-medium text-slate-900 tabular-nums">
                                {formatBytes(cfg.external.fileSizeBytes)}
                              </span>
                            </div>
                            <div>
                              <span className="text-slate-400 block">Định dạng</span>
                              <span className="font-mono font-medium text-slate-900 truncate block">
                                {cfg.external.mimeType.replace('audio/', '').toUpperCase()}
                              </span>
                            </div>
                          </div>

                          <button
                            type="button"
                            onClick={() => cfg.inputRef.current?.click()}
                            className="text-xs font-medium text-amber-800 hover:underline"
                          >
                            Đổi tệp âm thanh khác
                          </button>
                        </div>
                      )}
                    </div>

                    {slotErr && (
                      <p role="alert" className="text-xs text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-2">
                        {slotErr}
                      </p>
                    )}
                  </div>
                ) : (
                  /* MODE 2: SELECT FROM GROUPED INSTRUMENT LIBRARY */
                  <div className="space-y-3">
                    <div>
                      <label
                        htmlFor={`select-sample-${cfg.slot}`}
                        className="block text-xs font-medium text-slate-700 mb-1.5"
                      >
                        Chọn nhạc cụ &amp; nốt từ kho âm thanh
                      </label>
                      <select
                        id={`select-sample-${cfg.slot}`}
                        value={cfg.libSelectedId}
                        onChange={(e) => cfg.onSelectLib(e.target.value)}
                        className="w-full px-3 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-900"
                      >
                        {groupedSamples.map((group) => (
                          <optgroup
                            key={group.key}
                            label={`${group.instrumentName} (Họ ${group.family})`}
                          >
                            {group.notes.map((n) => (
                              <option key={n.id} value={n.id}>
                                {n.title} — Nốt {n.pitch} ({Math.round(n.frequencyHz)} Hz · {n.durationSec.toFixed(1)}s)
                              </option>
                            ))}
                          </optgroup>
                        ))}
                      </select>
                    </div>

                    {cfg.resolved && (
                      <div className="p-3.5 bg-white border border-slate-200 rounded-lg space-y-2">
                        <div className="flex items-center justify-between gap-2 text-xs">
                          <span className="font-semibold text-slate-900 truncate">
                            {cfg.resolved.title}
                          </span>
                          <span className="font-mono text-amber-800 tabular-nums shrink-0">
                            {cfg.resolved.pitch} · {cfg.resolved.frequencyHz.toFixed(1)} Hz
                          </span>
                        </div>
                        <div className="grid grid-cols-2 gap-x-4 gap-y-1.5 text-xs text-slate-600">
                          <div>
                            <span className="text-slate-500">Nhạc cụ: </span>
                            <span className="font-medium text-slate-900">
                              {cfg.resolved.instrumentName}
                            </span>
                          </div>
                          <div>
                            <span className="text-slate-500">Họ: </span>
                            <span className="font-medium text-slate-900">
                              {cfg.resolved.family}
                            </span>
                          </div>
                          <div>
                            <span className="text-slate-500">Giấy phép: </span>
                            <span className="font-medium text-slate-900">
                              {cfg.resolved.license}
                            </span>
                          </div>
                          <div>
                            <span className="text-slate-500">Chất lượng: </span>
                            <span className="font-medium text-slate-900 tabular-nums">
                              {avgRating} / 5 ({cfg.resolved.ratingCount})
                            </span>
                          </div>
                        </div>
                        <p className="text-xs text-slate-500 truncate" title={cfg.resolved.source}>
                          Nguồn: {cfg.resolved.source}
                        </p>
                      </div>
                    )}
                  </div>
                )}
              </div>

              {/* Playback Action for this slot */}
              <div className="pt-2">
                {cfg.resolved ? (
                  isCurrent ? (
                    <button
                      type="button"
                      onClick={onStopPlayback}
                      className="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-medium bg-slate-900 text-white rounded-lg hover:bg-slate-800 transition-colors"
                    >
                      <Square className="w-4 h-4" />
                      Dừng: {cfg.resolved.title}
                    </button>
                  ) : (
                    <button
                      type="button"
                      onClick={() => onPlaySample(cfg.resolved!)}
                      className="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-medium bg-white border border-slate-300 text-slate-900 rounded-lg hover:bg-slate-100 transition-colors"
                    >
                      <Play className="w-4 h-4" />
                      Phát: {cfg.resolved.title}
                    </button>
                  )
                ) : (
                  <button
                    type="button"
                    disabled
                    className="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-medium bg-slate-100 border border-slate-200 text-slate-400 rounded-lg cursor-not-allowed"
                  >
                    <Play className="w-4 h-4" />
                    Chưa có tệp âm thanh cho {cfg.label}
                  </button>
                )}
              </div>
            </div>
          );
        })}
      </div>
    </section>
  );
}
