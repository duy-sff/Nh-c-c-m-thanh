/**
 * AudioStorageService (src/Services/AudioStorageService.ts)
 * Handles uploading user audio samples to /api/audio/upload and building download URLs.
 */
export class AudioStorageService {
  static async uploadBase64Audio(params: {
    base64Data: string;
    mimeType: string;
    fileName: string;
  }): Promise<string> {
    const resp = await fetch('/api/audio/upload', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(params),
    });

    const data = (await resp.json()) as { audioUrl?: string; error?: string };
    if (!resp.ok || !data.audioUrl) {
      throw new Error(data.error || 'Tải tệp âm thanh lên máy chủ thất bại.');
    }
    return data.audioUrl;
  }

  static buildDownloadUrl(audioUrl: string): string {
    const separator = audioUrl.includes('?') ? '&' : '?';
    return `${audioUrl}${separator}download=1`;
  }
}
