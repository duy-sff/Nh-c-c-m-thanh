import { useRef, useState } from 'react';
import {
  AlertTriangle,
  AudioWaveform,
  Flag,
  Mic,
  Play,
  RefreshCw,
  Square,
  Upload,
} from 'lucide-react';
import type { AIRecognitionResult, InstrumentFamily, SoundSample } from '../types.ts';
import { INSTRUMENT_FAMILIES } from '../data/seedCatalog.ts';
import { AudioClassifierService } from '../Services/AudioClassifierService.ts';

interface AISearchPanelProps {
  samples: SoundSample[];
  activeSampleId: string | null;
  isPlaying: boolean;
  onPlaySample: (sample: SoundSample) => void;
  onStopPlayback: () => void;
  onSwitchToBrowse: (familyFilter?: InstrumentFamily | 'Tất cả') => void;
  onSubmitFeedback: (payload: {
    queryId: string;
    sampleId: string;
    sampleTitle: string;
    predictedFamily: string;
    reason: string;
  }) => Promise<void>;
  onTrackAiSearch: () => void;
  isSignedIn: boolean;
  onRequestSignIn: () => void;
}

type SearchStatus = 'empty' | 'processing' | 'error' | 'success';

interface SelectedAudioState {
  base64: string;
  mimeType: string;
  fileName: string;
  durationSec: number;
  previewUrl: string;
}

export function AISearchPanel({
  samples,
  activeSampleId,
  isPlaying,
  onPlaySample,
  onStopPlayback,
  onSwitchToBrowse,
  onSubmitFeedback,
  onTrackAiSearch,
  isSignedIn,
  onRequestSignIn,
}: AISearchPanelProps) {
  const fileInputRef = useRef<HTMLInputElement | null>(null);
  const mediaRecorderRef = useRef<MediaRecorder | null>(null);
  const recordChunksRef = useRef<Blob[]>([]);

  const [selectedAudio, setSelectedAudio] = useState<SelectedAudioState | null>(null);
  const [status, setStatus] = useState<SearchStatus>('empty');
  const [errorMsg, setErrorMsg] = useState<string>('');
  const [result, setResult] = useState<AIRecognitionResult | null>(null);
  const [resultFamilyFilter, setResultFamilyFilter] = useState<InstrumentFamily | 'Tất cả'>('Tất cả');
  const [isRecording, setIsRecording] = useState(false);

  // Feedback modal/inline state
  const [feedbackTarget, setFeedbackTarget] = useState<SoundSample | null>(null);
  const [feedbackReason, setFeedbackReason] = useState('Nhận diện sai họ nhạc cụ hoặc khác âm sắc');
  const [feedbackSubmitting, setFeedbackSubmitting] = useState(false);
  const [feedbackConfirmed, setFeedbackConfirmed] = useState<string | null>(null);

  const readAudioDuration = (objectUrl: string): Promise<number> =>
    AudioClassifierService.readAudioDuration(objectUrl);

  const runRecognition = async (audioPayload: SelectedAudioState) => {
    setStatus('processing');
    setErrorMsg('');
    setFeedbackConfirmed(null);

    try {
      const data = await AudioClassifierService.recognizeSample({
        audioBase64: audioPayload.base64,
        mimeType: audioPayload.mimeType,
        fileName: audioPayload.fileName,
        durationSec: audioPayload.durationSec,
        catalog: samples,
      });

      setResult(data);
      setResultFamilyFilter('Tất cả');
      setStatus('success');
      onTrackAiSearch();
    } catch (err) {
      setStatus('error');
      setErrorMsg(
        err instanceof Error ? err.message : 'Đã xảy ra lỗi khi phân tích đoạn âm mẫu.'
      );
    }
  };

  const handleFileChange = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;

    if (file.size > 6 * 1024 * 1024) {
      setSelectedAudio(null);
      setStatus('error');
      setErrorMsg(
        `Tệp "${file.name}" có dung lượng ${(file.size / (1024 * 1024)).toFixed(1)}MB, vượt quá giới hạn tối đa 6MB.`
      );
      return;
    }

    const previewUrl = URL.createObjectURL(file);
    const durationSec = await readAudioDuration(previewUrl);

    if (durationSec > 15) {
      setSelectedAudio(null);
      setStatus('error');
      setErrorMsg(
        `Tệp "${file.name}" dài ${durationSec} giây, vượt quá giới hạn tối đa 15 giây (khuyến nghị <= 5 giây cho một nốt đơn hoặc nét giai điệu).`
      );
      return;
    }

    const reader = new FileReader();
    reader.onload = () => {
      const base64 = typeof reader.result === 'string' ? reader.result : '';
      const audioPayload: SelectedAudioState = {
        base64,
        mimeType: file.type || 'audio/wav',
        fileName: file.name,
        durationSec,
        previewUrl,
      };
      setSelectedAudio(audioPayload);
      runRecognition(audioPayload);
    };
    reader.onerror = () => {
      setStatus('error');
      setErrorMsg('Không thể đọc tệp âm thanh từ thiết bị.');
    };
    reader.readAsDataURL(file);
  };

  const handleUseBuiltInProbe = async (probe: {
    label: string;
    url: string;
    durationSec: number;
  }) => {
    setStatus('processing');
    setErrorMsg('');
    try {
      const res = await fetch(probe.url);
      if (!res.ok) throw new Error('Không thể tải mẫu thử nghiệm từ máy chủ.');
      const blob = await res.blob();
      const previewUrl = URL.createObjectURL(blob);
      const reader = new FileReader();
      reader.onload = () => {
        const base64 = typeof reader.result === 'string' ? reader.result : '';
        const audioPayload: SelectedAudioState = {
          base64,
          mimeType: 'audio/wav',
          fileName: `${probe.label}.wav`,
          durationSec: probe.durationSec,
          previewUrl,
        };
        setSelectedAudio(audioPayload);
        runRecognition(audioPayload);
      };
      reader.readAsDataURL(blob);
    } catch (err) {
      setStatus('error');
      setErrorMsg(err instanceof Error ? err.message : 'Lỗi tải mẫu thử nghiệm.');
    }
  };

  const toggleRecording = async () => {
    if (isRecording) {
      mediaRecorderRef.current?.stop();
      setIsRecording(false);
      return;
    }

    try {
      const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
      const recorder = new MediaRecorder(stream);
      recordChunksRef.current = [];

      recorder.ondataavailable = (ev) => {
        if (ev.data.size > 0) recordChunksRef.current.push(ev.data);
      };

      recorder.onstop = async () => {
        stream.getTracks().forEach((t) => t.stop());
        const blob = new Blob(recordChunksRef.current, { type: recorder.mimeType || 'audio/webm' });
        const previewUrl = URL.createObjectURL(blob);
        const durationSec = await readAudioDuration(previewUrl);
        const reader = new FileReader();
        reader.onload = () => {
          const base64 = typeof reader.result === 'string' ? reader.result : '';
          const audioPayload: SelectedAudioState = {
            base64,
            mimeType: blob.type || 'audio/webm',
            fileName: `ghi-am-${new Date().toISOString().slice(11, 19).replace(/:/g, '-')}.webm`,
            durationSec: Math.min(durationSec, 5.0),
            previewUrl,
          };
          setSelectedAudio(audioPayload);
          runRecognition(audioPayload);
        };
        reader.readAsDataURL(blob);
      };

      mediaRecorderRef.current = recorder;
      recorder.start();
      setIsRecording(true);

      window.setTimeout(() => {
        if (recorder.state === 'recording') {
          recorder.stop();
          setIsRecording(false);
        }
      }, 4800);
    } catch {
      setStatus('error');
      setErrorMsg('Không thể truy cập micro trên trình duyệt. Vui lòng cấp quyền hoặc tải lên tệp âm thanh.');
    }
  };

  const handleFeedbackSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!feedbackTarget || !result) return;
    if (!isSignedIn) {
      onRequestSignIn();
      return;
    }
    setFeedbackSubmitting(true);
    try {
      await onSubmitFeedback({
        queryId: result.queryId,
        sampleId: feedbackTarget.id,
        sampleTitle: feedbackTarget.title,
        predictedFamily: result.predictedFamily,
        reason: feedbackReason.trim() || 'Kết quả không khớp âm sắc thực tế',
      });
      setFeedbackConfirmed(`Đã ghi nhận phản hồi cho mẫu "${feedbackTarget.title}" (Mã truy vấn: ${result.queryId}).`);
      setFeedbackTarget(null);
    } finally {
      setFeedbackSubmitting(false);
    }
  };

  const matchedSamples = (result?.matches || [])
    .map((m) => {
      const found = samples.find((s) => s.id === m.sampleId);
      return found ? { ...m, sample: found } : null;
    })
    .filter((item): item is { sampleId: string; similarityScore: number; matchReason: string; sample: SoundSample } =>
      Boolean(item)
    )
    .filter((item) => resultFamilyFilter === 'Tất cả' || item.sample.family === resultFamilyFilter);

  return (
    <section
      aria-labelledby="ai-search-heading"
      className="bg-white border border-slate-200 rounded-xl p-6 space-y-6"
    >
      <div className="flex flex-col md:flex-row md:items-start md:justify-between gap-4 border-b border-slate-200 pb-4">
        <div className="space-y-1">
          <h2 id="ai-search-heading" className="text-xl font-semibold text-slate-900">
            Tìm nhạc cụ bằng âm mẫu &amp; AI nhận diện giai điệu
          </h2>
          <p className="text-sm text-slate-600">
            Tải lên một nốt đơn hoặc đoạn giai điệu ngắn để AI nhận diện họ nhạc cụ, cao độ và đối chiếu âm sắc gần nhất trong kho.
          </p>
        </div>
        <button
          type="button"
          onClick={() => onSwitchToBrowse('Tất cả')}
          className="text-sm font-medium text-amber-800 hover:text-amber-900 underline underline-offset-4 whitespace-nowrap shrink-0"
        >
          Chuyển sang lọc kho mẫu thủ công
        </button>
      </div>

      {/* Upload & Record Form */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div className="lg:col-span-5 space-y-4 border border-slate-200 rounded-xl p-5 bg-slate-50/60">
          <div>
            <label
              htmlFor="audio-sample-upload"
              className="block text-sm font-semibold text-slate-900 mb-1"
            >
              Tải tệp âm thanh nốt đơn hoặc giai điệu ngắn
            </label>
            <p className="text-xs text-slate-600 leading-relaxed">
              Giới hạn thời lượng khuyến nghị <strong className="font-semibold text-slate-900">&lt;= 5 giây</strong> (tối đa 15 giây, dung lượng &lt;= 6MB, hỗ trợ WAV, MP3, OGG, WEBM).
            </p>
          </div>

          <input
            ref={fileInputRef}
            id="audio-sample-upload"
            type="file"
            accept="audio/*"
            onChange={handleFileChange}
            className="block w-full text-sm text-slate-700 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border file:border-slate-300 file:text-sm file:font-medium file:bg-white file:text-slate-900 hover:file:bg-slate-100 cursor-pointer"
          />

          <div className="flex flex-wrap items-center gap-3 pt-1">
            <button
              type="button"
              onClick={() => fileInputRef.current?.click()}
              className="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium bg-slate-900 text-white rounded-lg hover:bg-slate-800 transition-colors whitespace-nowrap shrink-0"
            >
              <Upload className="w-4 h-4" />
              Chọn tệp âm mẫu
            </button>

            <button
              type="button"
              onClick={toggleRecording}
              className={`inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg border transition-colors whitespace-nowrap shrink-0 ${
                isRecording
                  ? 'bg-red-600 border-red-600 text-white hover:bg-red-700'
                  : 'bg-white border-slate-300 text-slate-900 hover:bg-slate-100'
              }`}
            >
              <Mic className="w-4 h-4" />
              {isRecording ? 'Dừng ghi âm (tối đa 5s)' : 'Ghi âm trực tiếp'}
            </button>
          </div>

          {/* Quick probes */}
          <div className="pt-2 border-t border-slate-200 space-y-2">
            <p className="text-xs font-medium text-slate-600">
              Hoặc kiểm thử nhanh với âm mẫu có sẵn:
            </p>
            <div className="flex flex-wrap gap-2">
              <button
                type="button"
                onClick={() =>
                  handleUseBuiltInProbe({
                    label: 'Guitar_C4_Probe',
                    url: '/api/audio/probe-guitar?family=D%C3%A2y&freq=261.63&dur=2.4&variant=1',
                    durationSec: 2.4,
                  })
                }
                className="px-3 py-1.5 text-xs font-medium bg-white border border-slate-300 text-slate-800 rounded-md hover:bg-slate-100 transition-colors"
              >
                Thử mẫu Guitar C4
              </button>
              <button
                type="button"
                onClick={() =>
                  handleUseBuiltInProbe({
                    label: 'DanTranh_C5_Probe',
                    url: '/api/audio/probe-dantranh?family=D%C3%A2n%20t%E1%BB%99c&freq=523.25&dur=2.6&variant=1',
                    durationSec: 2.6,
                  })
                }
                className="px-3 py-1.5 text-xs font-medium bg-white border border-slate-300 text-slate-800 rounded-md hover:bg-slate-100 transition-colors"
              >
                Thử mẫu Đàn Tranh C5
              </button>
              <button
                type="button"
                onClick={() =>
                  handleUseBuiltInProbe({
                    label: 'Piano_A4_Probe',
                    url: '/api/audio/probe-piano?family=Ph%C3%ADm&freq=440&dur=2.5&variant=1',
                    durationSec: 2.5,
                  })
                }
                className="px-3 py-1.5 text-xs font-medium bg-white border border-slate-300 text-slate-800 rounded-md hover:bg-slate-100 transition-colors"
              >
                Thử mẫu Piano A4
              </button>
            </div>
          </div>

          {selectedAudio && (
            <div className="pt-2 border-t border-slate-200 space-y-2">
              <div className="flex items-center justify-between text-xs text-slate-600">
                <span className="truncate font-medium text-slate-900">{selectedAudio.fileName}</span>
                <span className="font-mono tabular-nums shrink-0">{selectedAudio.durationSec}s</span>
              </div>
              <audio controls src={selectedAudio.previewUrl} className="w-full h-9" />
            </div>
          )}

          <p className="text-xs text-slate-500 leading-relaxed">
            Điều kiện sử dụng: Tệp âm thanh tải lên chỉ dùng để phân tích đặc trưng âm học và đối chiếu mẫu, không công bố công khai nếu bạn không gửi đóng góp vào kho.
          </p>
        </div>

        {/* Status & Results Area */}
        <div className="lg:col-span-7 space-y-4">
          {status === 'empty' && (
            <div
              role="status"
              className="border border-dashed border-slate-300 rounded-xl p-8 text-center space-y-2"
            >
              <AudioWaveform className="w-8 h-8 text-slate-400 mx-auto" />
              <p className="text-base font-semibold text-slate-900">Chưa có kết quả</p>
              <p className="text-sm text-slate-600 max-w-md mx-auto">
                Hãy tải lên một tệp âm mẫu hoặc chọn mẫu thử nghiệm ở cột bên trái để AI nhận diện nhạc cụ và giai điệu.
              </p>
            </div>
          )}

          {status === 'processing' && (
            <div
              role="status"
              aria-live="polite"
              className="border border-amber-200 bg-amber-50/60 rounded-xl p-8 text-center space-y-3"
            >
              <RefreshCw className="w-7 h-7 text-amber-700 animate-spin mx-auto" />
              <p className="text-base font-semibold text-slate-900">Đang xử lý...</p>
              <p className="text-sm text-slate-600">
                Hệ thống đang trích xuất đặc trưng âm sắc, cao độ và đối chiếu với kho mẫu âm thanh.
              </p>
            </div>
          )}

          {status === 'error' && (
            <div
              role="alert"
              className="border border-red-200 bg-red-50 rounded-xl p-6 space-y-4"
            >
              <div className="flex items-start gap-3">
                <AlertTriangle className="w-5 h-5 text-red-700 shrink-0 mt-0.5" />
                <div className="space-y-1">
                  <p className="text-base font-semibold text-red-900">Có lỗi</p>
                  <p className="text-sm text-red-800">{errorMsg}</p>
                </div>
              </div>
              <div className="flex flex-wrap items-center gap-3">
                {selectedAudio && (
                  <button
                    type="button"
                    onClick={() => runRecognition(selectedAudio)}
                    className="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium bg-red-700 text-white rounded-lg hover:bg-red-800 transition-colors"
                  >
                    <RefreshCw className="w-4 h-4" />
                    Thử lại
                  </button>
                )}
                <button
                  type="button"
                  onClick={() => onSwitchToBrowse('Tất cả')}
                  className="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium bg-white border border-red-300 text-red-900 rounded-lg hover:bg-red-100 transition-colors"
                >
                  Chuyển sang lọc kho mẫu thủ công
                </button>
              </div>
            </div>
          )}

          {status === 'success' && result && (
            <div className="space-y-5">
              {/* Prediction Summary */}
              <div className="border border-slate-200 rounded-xl p-5 bg-slate-50/60 space-y-3">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div>
                    <p className="text-xs font-medium text-slate-500">Họ nhạc cụ dự đoán</p>
                    <h3 className="text-lg font-semibold text-slate-900">
                      {result.predictedInstrument} · Họ {result.predictedFamily}
                    </h3>
                  </div>
                  <div className="text-right font-mono tabular-nums text-sm">
                    <span className="text-slate-600">Độ tin cậy: </span>
                    <span className="font-semibold text-amber-800">
                      {Math.round(result.confidence)}%
                    </span>
                  </div>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm pt-1">
                  <div>
                    <span className="text-xs text-slate-500 block">Cao độ nhận diện</span>
                    <span className="font-mono font-semibold text-slate-900">{result.detectedPitch}</span>
                  </div>
                  <div>
                    <span className="text-xs text-slate-500 block">Chuỗi nốt giai điệu</span>
                    <span className="font-mono text-slate-900">
                      {result.melodyNotes.length > 0 ? result.melodyNotes.join(' - ') : result.detectedPitch}
                    </span>
                  </div>
                  <div>
                    <span className="text-xs text-slate-500 block">Nhịp độ &amp; Độ ngân</span>
                    <span className="text-slate-900">{result.tempoDescription}</span>
                  </div>
                </div>

                <p className="text-sm text-slate-700 leading-relaxed pt-1 border-t border-slate-200">
                  {result.timbreSummary}
                </p>
              </div>

              {feedbackConfirmed && (
                <div
                  role="status"
                  className="px-4 py-2.5 bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm rounded-lg"
                >
                  {feedbackConfirmed}
                </div>
              )}

              {/* Filter results by family */}
              <div className="flex flex-wrap items-center justify-between gap-3">
                <h4 className="text-sm font-semibold text-slate-900">
                  Mẫu âm sắc gần nhất trong kho ({matchedSamples.length})
                </h4>
                <div className="flex items-center gap-1 p-1 bg-slate-100 rounded-lg overflow-x-auto">
                  {(['Tất cả', ...INSTRUMENT_FAMILIES] as const).map((fam) => (
                    <button
                      key={fam}
                      type="button"
                      onClick={() => setResultFamilyFilter(fam)}
                      className={`px-2.5 py-1 text-xs font-medium rounded-md transition-colors whitespace-nowrap shrink-0 ${
                        resultFamilyFilter === fam
                          ? 'bg-white text-slate-900 shadow-sm'
                          : 'text-slate-600 hover:text-slate-900'
                      }`}
                    >
                      {fam}
                    </button>
                  ))}
                </div>
              </div>

              {matchedSamples.length === 0 ? (
                <div className="border border-slate-200 rounded-xl p-6 text-center text-sm text-slate-600">
                  Không có mẫu khớp nào thuộc họ "{resultFamilyFilter}". Hãy chọn "Tất cả" hoặc mở rộng tìm kiếm trong kho mẫu.
                </div>
              ) : (
                <div className="divide-y divide-slate-200 border border-slate-200 rounded-xl bg-white">
                  {matchedSamples.map(({ sample, similarityScore, matchReason }) => {
                    const isCurrent = activeSampleId === sample.id && isPlaying;
                    return (
                      <div
                        key={sample.id}
                        className="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                      >
                        <div className="space-y-1 min-w-0">
                          <div className="flex flex-wrap items-center gap-2">
                            <span className="text-sm font-semibold text-slate-900">{sample.title}</span>
                            <span className="text-xs text-slate-500">·</span>
                            <span className="text-xs text-slate-600">{sample.instrumentName}</span>
                            <span className="text-xs text-slate-500">·</span>
                            <span className="text-xs font-mono text-amber-800 tabular-nums">
                              Khớp {Math.round(similarityScore)}%
                            </span>
                          </div>
                          <div className="text-xs text-slate-600 flex flex-wrap items-center gap-2">
                            <span>Họ {sample.family}</span>
                            <span aria-hidden="true">/</span>
                            <span className="font-mono">Cao độ {sample.pitch}</span>
                            <span aria-hidden="true">/</span>
                            <span>{sample.license}</span>
                          </div>
                          <p className="text-xs text-slate-500">
                            {matchReason} — Nguồn: {sample.source}
                          </p>
                        </div>

                        <div className="flex items-center gap-2 shrink-0">
                          {isCurrent ? (
                            <button
                              type="button"
                              onClick={onStopPlayback}
                              className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium bg-slate-900 text-white rounded-lg hover:bg-slate-800 transition-colors whitespace-nowrap"
                            >
                              <Square className="w-3.5 h-3.5" />
                              Dừng: {sample.title}
                            </button>
                          ) : (
                            <button
                              type="button"
                              onClick={() => onPlaySample(sample)}
                              className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium bg-white border border-slate-300 text-slate-900 rounded-lg hover:bg-slate-100 transition-colors whitespace-nowrap"
                            >
                              <Play className="w-3.5 h-3.5" />
                              Phát: {sample.title}
                            </button>
                          )}

                          <button
                            type="button"
                            onClick={() => {
                              setFeedbackTarget(sample);
                              setFeedbackReason('Nhận diện sai họ nhạc cụ hoặc khác âm sắc');
                            }}
                            className="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:text-red-700 border border-slate-200 rounded-lg hover:border-red-200 transition-colors whitespace-nowrap"
                            title="Phản hồi kết quả không phù hợp"
                          >
                            <Flag className="w-3.5 h-3.5" />
                            Phản hồi
                          </button>
                        </div>
                      </div>
                    );
                  })}
                </div>
              )}

              {/* Feedback Form Drawer */}
              {feedbackTarget && (
                <form
                  onSubmit={handleFeedbackSubmit}
                  className="border border-amber-200 bg-amber-50/50 rounded-xl p-4 space-y-3"
                >
                  <div className="flex items-center justify-between">
                    <h5 className="text-sm font-semibold text-slate-900">
                      Phản hồi kết quả không phù hợp: {feedbackTarget.title}
                    </h5>
                    <button
                      type="button"
                      onClick={() => setFeedbackTarget(null)}
                      className="text-xs text-slate-600 hover:text-slate-900"
                    >
                      Đóng
                    </button>
                  </div>
                  <p className="text-xs text-slate-600 font-mono">
                    Mã truy vấn: {result.queryId} · Mã mẫu: {feedbackTarget.id}
                  </p>
                  <textarea
                    rows={2}
                    required
                    maxLength={400}
                    value={feedbackReason}
                    onChange={(e) => setFeedbackReason(e.target.value)}
                    placeholder="Mô tả lý do mẫu âm thanh chưa phù hợp..."
                    className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg text-slate-900"
                  />
                  <div className="flex justify-end gap-2">
                    <button
                      type="submit"
                      disabled={feedbackSubmitting}
                      className="px-4 py-1.5 text-xs font-medium bg-slate-900 text-white rounded-lg hover:bg-slate-800 disabled:opacity-50"
                    >
                      {feedbackSubmitting ? 'Đang gửi...' : 'Gửi phản hồi kết quả không phù hợp'}
                    </button>
                  </div>
                </form>
              )}
            </div>
          )}
        </div>
      </div>
    </section>
  );
}
