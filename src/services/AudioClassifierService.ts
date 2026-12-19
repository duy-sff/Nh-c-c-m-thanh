import type { AIRecognitionResult, SoundSample } from '../types.ts';

export interface RecognitionRequestPayload {
  audioBase64: string;
  mimeType: string;
  fileName: string;
  durationSec: number;
  catalog: SoundSample[];
}

/**
 * AudioClassifierService (mirrors src/Services/AudioClassifierService.php in the MVC layout)
 * Handles client-side audio inspection and server API communication for Gemini AI recognition.
 */
export class AudioClassifierService {
  static readAudioDuration(objectUrl: string): Promise<number> {
    return new Promise((resolve) => {
      const audio = new Audio();
      audio.preload = 'metadata';
      audio.onloadedmetadata = () => {
        const d = Number.isFinite(audio.duration) ? audio.duration : 2.5;
        resolve(Number(d.toFixed(2)));
      };
      audio.onerror = () => resolve(2.5);
      audio.src = objectUrl;
    });
  }

  static async recognizeSample(payload: RecognitionRequestPayload): Promise<AIRecognitionResult> {
    const controller = new AbortController();
    const timeoutId = window.setTimeout(() => controller.abort(), 35000);

    try {
      const catalogSummary = payload.catalog
        .filter((s) => s.status === 'published' && s.indexed)
        .map((s) => ({
          id: s.id,
          title: s.title,
          instrumentName: s.instrumentName,
          family: s.family,
          pitch: s.pitch,
          frequencyHz: s.frequencyHz,
        }));

      const resp = await fetch('/api/ai/recognize', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        signal: controller.signal,
        body: JSON.stringify({
          audioBase64: payload.audioBase64,
          mimeType: payload.mimeType,
          fileName: payload.fileName,
          durationSec: payload.durationSec,
          catalog: catalogSummary,
        }),
      });

      let data: { error?: string } & Partial<AIRecognitionResult> = {};
      try {
        data = await resp.json();
      } catch {
        throw new Error('Máy chủ trả về dữ liệu không hợp lệ khi phân tích âm thanh.');
      }

      if (!resp.ok) {
        throw new Error(data.error || 'Không thể xử lý tệp âm thanh với AI.');
      }

      return data as AIRecognitionResult;
    } catch (err) {
      if (err instanceof DOMException && err.name === 'AbortError') {
        throw new Error(
          'Quá thời gian xử lý (35 giây). Vui lòng bấm Thử lại hoặc chọn tệp âm thanh ngắn hơn.'
        );
      }
      if (err instanceof TypeError && err.message.toLowerCase().includes('fetch')) {
        throw new Error(
          'Không thể kết nối tới máy chủ xử lý âm thanh. Vui lòng kiểm tra kết nối và bấm Thử lại.'
        );
      }
      throw err instanceof Error
        ? err
        : new Error('Đã xảy ra lỗi khi phân tích đoạn âm mẫu.');
    } finally {
      window.clearTimeout(timeoutId);
    }
  }
}
