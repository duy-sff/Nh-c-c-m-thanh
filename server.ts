import { GoogleGenAI } from '@google/genai';
import dotenv from 'dotenv';
import express from 'express';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';
import { createServer as createViteServer } from 'vite';
import type { AnalyticsSummary, DailyAnalyticsPoint, InstrumentFamily } from './src/types.ts';
import { SEED_SAMPLES } from './src/data/seedCatalog.ts';
import { SampleRepository } from './src/Models/SampleRepository.ts';

dotenv.config();

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const PORT = 3000;

const ai = new GoogleGenAI({
  apiKey: process.env.GEMINI_API_KEY,
  httpOptions: { headers: { 'User-Agent': 'aistudio-build' }, timeout: 25000 },
});

function normalizeAudioMimeType(mimeType?: string, fileName?: string): string {
  const raw = (mimeType || '').toLowerCase().split(';')[0].trim();
  const ext = (fileName || '').toLowerCase().split('.').pop() || '';
  const map: Record<string, string> = {
    'audio/x-wav': 'audio/wav',
    'audio/wave': 'audio/wav',
    'audio/vnd.wave': 'audio/wav',
    'audio/mp3': 'audio/mpeg',
    'audio/x-mpeg': 'audio/mpeg',
    'audio/x-m4a': 'audio/mp4',
    'audio/m4a': 'audio/mp4',
    'audio/x-flac': 'audio/flac',
    'video/webm': 'audio/webm',
  };
  if (raw && map[raw]) return map[raw];
  if (raw.startsWith('audio/')) return raw;
  if (ext === 'wav') return 'audio/wav';
  if (ext === 'mp3') return 'audio/mpeg';
  if (ext === 'ogg') return 'audio/ogg';
  if (ext === 'webm') return 'audio/webm';
  if (ext === 'm4a' || ext === 'mp4') return 'audio/mp4';
  if (ext === 'flac') return 'audio/flac';
  return 'audio/wav';
}

// In-memory store for user-uploaded audio clips served back via /api/audio/uploaded-*
const uploadedAudioStore = new Map<string, { buffer: Buffer; mimeType: string; fileName: string }>();

// Live server-side traffic & download telemetry (supplements Firestore for unauthenticated guests + 7-day baseline)
const todayDate = new Date();
const formatDayKey = (d: Date) => d.toISOString().slice(0, 10);
const formatDayLabel = (d: Date) =>
  `${String(d.getDate()).padStart(2, '0')}/${String(d.getMonth() + 1).padStart(2, '0')}`;

const baselineSeries: DailyAnalyticsPoint[] = Array.from({ length: 7 }, (_, idx) => {
  const d = new Date(todayDate);
  d.setDate(todayDate.getDate() - (6 - idx));
  return {
    dayKey: formatDayKey(d),
    label: formatDayLabel(d),
    visits: 0,
    plays: 0,
    downloads: 0,
    aiSearches: 0,
  };
});

const familyTotals: Record<InstrumentFamily, { downloads: number; plays: number }> = {
  'Dây': { downloads: 0, plays: 0 },
  'Phím': { downloads: 0, plays: 0 },
  'Hơi': { downloads: 0, plays: 0 },
  'Gõ': { downloads: 0, plays: 0 },
  'Dân tộc': { downloads: 0, plays: 0 },
};

// Deterministic acoustic WAV synthesizer for curated library samples
function synthesizeAcousticWav(params: {
  family: string;
  frequencyHz: number;
  durationSec: number;
  variant?: number;
}): Buffer {
  const sampleRate = 22050;
  const duration = Math.min(Math.max(params.durationSec, 0.5), 6.0);
  const numSamples = Math.floor(sampleRate * duration);
  const pcm = new Int16Array(numSamples);
  const f0 = Math.min(Math.max(params.frequencyHz || 440, 55), 2500);
  const family = params.family;
  const variant = params.variant ?? 1;

  for (let i = 0; i < numSamples; i++) {
    const t = i / sampleRate;
    let sample = 0;

    if (family === 'Phím') {
      // Piano hammer strike + bright harmonic decay
      const attack = Math.min(1, t / 0.008);
      const decay = Math.exp(-2.6 * t);
      const env = attack * decay;
      sample =
        0.55 * Math.sin(2 * Math.PI * f0 * t) +
        0.28 * Math.sin(2 * Math.PI * f0 * 2.001 * t) * Math.exp(-3.4 * t) +
        0.15 * Math.sin(2 * Math.PI * f0 * 3.003 * t) * Math.exp(-4.5 * t) +
        0.08 * Math.sin(2 * Math.PI * f0 * 4.006 * t) * Math.exp(-6.0 * t);
      sample *= env;
    } else if (family === 'Dây') {
      if (variant % 2 === 0) {
        // Bowed violin / cello with subtle vibrato
        const attack = Math.min(1, t / 0.09);
        const release = t > duration - 0.15 ? Math.max(0, (duration - t) / 0.15) : 1;
        const vibrato = 1 + 0.0045 * Math.sin(2 * Math.PI * 5.5 * t);
        const f = f0 * vibrato;
        sample =
          0.5 * Math.sin(2 * Math.PI * f * t) +
          0.25 * Math.sin(2 * Math.PI * f * 2 * t) +
          0.16 * Math.sin(2 * Math.PI * f * 3 * t) +
          0.09 * Math.sin(2 * Math.PI * f * 4 * t);
        sample *= attack * release * 0.85;
      } else {
        // Plucked acoustic guitar
        const attack = Math.min(1, t / 0.005);
        const decay = Math.exp(-2.2 * t);
        sample =
          0.58 * Math.sin(2 * Math.PI * f0 * t) +
          0.26 * Math.sin(2 * Math.PI * f0 * 2 * t) * Math.exp(-3.8 * t) +
          0.14 * Math.sin(2 * Math.PI * f0 * 3 * t) * Math.exp(-5.4 * t) +
          0.06 * Math.sin(2 * Math.PI * f0 * 5 * t) * Math.exp(-7.5 * t);
        sample *= attack * decay;
      }
    } else if (family === 'Hơi') {
      // Wind / Brass gentle breath swell & odd/even overtones
      const attack = Math.min(1, t / 0.07);
      const release = t > duration - 0.12 ? Math.max(0, (duration - t) / 0.12) : 1;
      const breathMod = 1 + 0.003 * Math.sin(2 * Math.PI * 4.8 * t);
      const f = f0 * breathMod;
      sample =
        0.58 * Math.sin(2 * Math.PI * f * t) +
        0.22 * Math.sin(2 * Math.PI * f * 2 * t) +
        0.14 * Math.sin(2 * Math.PI * f * 3 * t) +
        0.04 * (Math.random() * 2 - 1) * Math.exp(-6 * t);
      sample *= attack * release * 0.85;
    } else if (family === 'Gõ') {
      // Percussion: resonant drum body + metallic/snare transient
      const bodyDecay = Math.exp(-8.5 * t);
      const pitchDrop = f0 * (1 + 0.8 * Math.exp(-28 * t));
      const noise = (Math.random() * 2 - 1) * Math.exp(-16 * t);
      const metallic =
        0.35 * Math.sin(2 * Math.PI * f0 * 1.48 * t) * Math.exp(-6 * t) +
        0.25 * Math.sin(2 * Math.PI * f0 * 2.31 * t) * Math.exp(-7.5 * t);
      sample = 0.55 * Math.sin(2 * Math.PI * pitchDrop * t) * bodyDecay + 0.35 * noise + metallic;
    } else {
      // Dân tộc: Đàn Tranh / Sáo Trúc crystalline plucked resonance with gentle pitch bend
      const attack = Math.min(1, t / 0.006);
      const decay = Math.exp(-1.9 * t);
      const bend = 1 + 0.012 * Math.exp(-10 * t) * Math.sin(2 * Math.PI * 6 * t);
      const f = f0 * bend;
      sample =
        0.52 * Math.sin(2 * Math.PI * f * t) +
        0.28 * Math.sin(2 * Math.PI * f * 2 * t) * Math.exp(-2.8 * t) +
        0.15 * Math.sin(2 * Math.PI * f * 3 * t) * Math.exp(-4.0 * t) +
        0.08 * Math.sin(2 * Math.PI * f * 4 * t) * Math.exp(-5.2 * t);
      sample *= attack * decay;
    }

    const clamped = Math.max(-0.95, Math.min(0.95, sample));
    pcm[i] = Math.round(clamped * 32767);
  }

  // Build 44-byte WAV header + PCM payload
  const dataSize = pcm.length * 2;
  const buffer = Buffer.alloc(44 + dataSize);
  buffer.write('RIFF', 0);
  buffer.writeUInt32LE(36 + dataSize, 4);
  buffer.write('WAVE', 8);
  buffer.write('fmt ', 12);
  buffer.writeUInt32LE(16, 16); // PCM chunk size
  buffer.writeUInt16LE(1, 20); // PCM format
  buffer.writeUInt16LE(1, 22); // Mono
  buffer.writeUInt32LE(sampleRate, 24);
  buffer.writeUInt32LE(sampleRate * 2, 28);
  buffer.writeUInt16LE(2, 32);
  buffer.writeUInt16LE(16, 34);
  buffer.write('data', 36);
  buffer.writeUInt32LE(dataSize, 40);
  for (let i = 0; i < pcm.length; i++) {
    buffer.writeInt16LE(pcm[i], 44 + i * 2);
  }
  return buffer;
}

async function startServer() {
  const app = express();
  app.use(express.json({ limit: '15mb' }));

  const uploadsDir = path.resolve(__dirname, 'storage', 'uploads');
  fs.mkdirSync(uploadsDir, { recursive: true });

  // Expose grouped multi-note catalog for the standalone embed widget & API consumers
  app.get('/api/samples', (_req, res) => {
    const groups = SampleRepository.groupByInstrument(SEED_SAMPLES);
    res.json({
      samples: SEED_SAMPLES,
      groups,
    });
  });

  // Serve real synthesized or uploaded audio files
  app.get('/api/audio/:sampleId', (req, res) => {
    const { sampleId } = req.params;

    // Deliberate error route for testing audio.onerror accessibility requirement
    if (sampleId === 'broken-test-sample' || sampleId.startsWith('missing-')) {
      res.status(404).json({ error: 'Tệp âm thanh không tồn tại hoặc bị hỏng.' });
      return;
    }

    if (sampleId.startsWith('uploaded-')) {
      const entry = uploadedAudioStore.get(sampleId);
      if (!entry) {
        res.status(404).json({ error: 'Không tìm thấy tệp âm thanh đã tải lên.' });
        return;
      }
      res.setHeader('Content-Type', entry.mimeType);
      res.setHeader('Content-Length', entry.buffer.length);
      if (req.query.download === '1') {
        res.setHeader('Content-Disposition', `attachment; filename="${entry.fileName}"`);
      }
      res.send(entry.buffer);
      return;
    }

    const family = typeof req.query.family === 'string' ? req.query.family : 'Dây';
    const freq = Number(req.query.freq) || 261.63;
    const duration = Number(req.query.dur) || 2.2;
    const variant = Number(req.query.variant) || 1;
    const wav = synthesizeAcousticWav({ family, frequencyHz: freq, durationSec: duration, variant });

    res.setHeader('Content-Type', 'audio/wav');
    res.setHeader('Content-Length', wav.length);
    res.setHeader('Cache-Control', 'public, max-age=3600');
    if (req.query.download === '1') {
      const safeName = sampleId.replace(/[^a-zA-Z0-9_\-]/g, '_');
      res.setHeader('Content-Disposition', `attachment; filename="${safeName}.wav"`);
    }
    res.send(wav);
  });

  // Store user-uploaded audio sample temporarily for playback & moderation
  app.post('/api/audio/upload', (req, res) => {
    try {
      const { base64Data, mimeType, fileName } = req.body as {
        base64Data?: string;
        mimeType?: string;
        fileName?: string;
      };
      if (!base64Data || !mimeType) {
        res.status(400).json({ error: 'Thiếu dữ liệu âm thanh hoặc định dạng MIME.' });
        return;
      }
      const cleanBase64 = base64Data.includes(',') ? base64Data.split(',')[1] : base64Data;
      const buffer = Buffer.from(cleanBase64, 'base64');
      if (buffer.length > 6 * 1024 * 1024) {
        res.status(413).json({ error: 'Tệp âm thanh vượt quá giới hạn 6MB.' });
        return;
      }
      const id = `uploaded-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
      const safeFile = (fileName || 'sample.wav').replace(/[^a-zA-Z0-9._\-]/g, '_');
      uploadedAudioStore.set(id, { buffer, mimeType, fileName: safeFile });
      try {
        fs.writeFileSync(path.join(uploadsDir, `${id}-${safeFile}`), buffer);
      } catch {
        // Non-blocking disk mirror
      }
      res.json({ audioUrl: `/api/audio/${id}` });
    } catch (error) {
      res.status(500).json({
        error: error instanceof Error ? error.message : 'Lỗi lưu tệp âm thanh trên máy chủ.',
      });
    }
  });

  // Gemini AI Melody & Instrument Recognition endpoint
  app.post('/api/ai/recognize', async (req, res) => {
    try {
      const { audioBase64, mimeType, fileName, durationSec, catalog } = req.body as {
        audioBase64?: string;
        mimeType?: string;
        fileName?: string;
        durationSec?: number;
        catalog?: Array<{
          id: string;
          title: string;
          instrumentName: string;
          family: string;
          pitch: string;
          frequencyHz: number;
        }>;
      };

      if (!audioBase64 || !mimeType) {
        res.status(400).json({ error: 'Vui lòng cung cấp tệp âm thanh hoặc bản ghi âm hợp lệ.' });
        return;
      }

      if (typeof durationSec === 'number' && durationSec > 15) {
        res.status(400).json({
          error: 'Đoạn âm thanh vượt quá giới hạn 15 giây (khuyến nghị <= 5 giây cho nốt đơn hoặc nét giai điệu ngắn).',
        });
        return;
      }

      if (!process.env.GEMINI_API_KEY) {
        res.status(500).json({
          error: 'Chưa cấu hình GEMINI_API_KEY trên máy chủ để thực hiện nhận diện AI.',
        });
        return;
      }

      const cleanBase64 = audioBase64.includes(',') ? audioBase64.split(',')[1] : audioBase64;
      const normalizedMime = normalizeAudioMimeType(mimeType, fileName);
      const safeCatalog = Array.isArray(catalog) ? catalog : [];
      const validIds = new Set(safeCatalog.map((c) => c.id));

      const catalogList = safeCatalog
        .map(
          (c) =>
            `- id: "${c.id}", title: "${c.title}", instrument: "${c.instrumentName}", family: "${c.family}", pitch: "${c.pitch}", freq: ${c.frequencyHz}Hz`
        )
        .join('\n');

      const promptText = `Bạn là chuyên gia âm học và nhận diện nhạc cụ. Hãy nghe đoạn âm thanh mẫu đính kèm (tên tệp: ${fileName || 'audio-clip'}) và phân tích:
1. Họ nhạc cụ chính xác nhất trong 5 giá trị sau: "Dây", "Phím", "Hơi", "Gõ", "Dân tộc".
2. Tên nhạc cụ cụ thể (ví dụ: Guitar Acoustic, Bass, Grand Piano, Violin, Sáo Trúc, Đàn Tranh, Trumpet, Trống Snare).
3. Cao độ chủ đạo (ví dụ: C4, A4, G3) và chuỗi nốt giai điệu nhận diện được.
4. Nhận xét ngắn gọn bằng tiếng Việt về âm sắc, độ ngân và nhịp điệu.
5. Xếp hạng tối đa 4 mẫu gần nhất về âm sắc và cao độ từ danh mục kho âm thanh sau đây (chỉ chọn các id có trong danh sách):
${catalogList}`;

      const interaction = await ai.interactions.create({
        model: 'gemini-3.5-flash-lite',
        store: false,
        system_instruction:
          'Luôn trả lời bằng JSON hợp lệ theo schema yêu cầu, nhận xét ngắn gọn chuyên sâu bằng tiếng Việt, chỉ chọn sampleId tồn tại trong danh sách được cung cấp.',
        input: [
          {
            type: 'audio',
            mime_type: normalizedMime,
            data: cleanBase64,
          },
          {
            type: 'text',
            text: promptText,
          },
        ],
        response_format: {
          type: 'text',
          mime_type: 'application/json',
          schema: {
            type: 'object',
            properties: {
              predictedFamily: {
                type: 'string',
                enum: ['Dây', 'Phím', 'Hơi', 'Gõ', 'Dân tộc'],
              },
              predictedInstrument: { type: 'string' },
              detectedPitch: { type: 'string' },
              melodyNotes: {
                type: 'array',
                items: { type: 'string' },
              },
              tempoDescription: { type: 'string' },
              timbreSummary: { type: 'string' },
              confidence: { type: 'number' },
              matches: {
                type: 'array',
                items: {
                  type: 'object',
                  properties: {
                    sampleId: { type: 'string' },
                    similarityScore: { type: 'number' },
                    matchReason: { type: 'string' },
                  },
                  required: ['sampleId', 'similarityScore', 'matchReason'],
                },
              },
            },
            required: [
              'predictedFamily',
              'predictedInstrument',
              'detectedPitch',
              'melodyNotes',
              'tempoDescription',
              'timbreSummary',
              'confidence',
              'matches',
            ],
          },
        },
      });

      const rawJson = interaction.output_text
        ?.trim()
        .replace(/^```json\s*/i, '')
        .replace(/```$/i, '')
        .trim();
      if (!rawJson) {
        res.status(502).json({ error: 'Mô hình AI không trả về kết quả phân tích âm thanh.' });
        return;
      }

      const parsed = JSON.parse(rawJson) as {
        predictedFamily?: string;
        predictedInstrument?: string;
        detectedPitch?: string;
        melodyNotes?: string[];
        tempoDescription?: string;
        timbreSummary?: string;
        confidence?: number;
        matches?: Array<{ sampleId: string; similarityScore: number; matchReason: string }>;
      };

      const toPercent = (val: unknown, fallback = 80) => {
        const num = typeof val === 'number' && Number.isFinite(val) ? val : fallback;
        const pct = num > 0 && num <= 1 ? num * 100 : num;
        return Math.max(0, Math.min(100, Math.round(pct)));
      };

      const filteredMatches = (parsed.matches || [])
        .filter((m) => validIds.has(m.sampleId))
        .map((m) => ({
          ...m,
          similarityScore: toPercent(m.similarityScore, 75),
        }));
      const queryId = `qry_${Date.now()}_${Math.random().toString(36).slice(2, 7)}`;

      // Track AI search in live telemetry
      baselineSeries[baselineSeries.length - 1].aiSearches += 1;

      res.json({
        queryId,
        ...parsed,
        confidence: toPercent(parsed.confidence, 85),
        matches: filteredMatches,
      });
    } catch (error) {
      console.error('Gemini audio recognition error:', error);
      const rawMessage =
        error instanceof Error ? error.message : 'Lỗi không xác định khi gọi AI nhận diện giai điệu.';
      const isTimeout =
        rawMessage.toLowerCase().includes('timeout') || rawMessage.toLowerCase().includes('aborted');
      res.status(502).json({
        error: isTimeout
          ? 'Máy chủ AI phản hồi quá thời gian cho phép. Vui lòng thử lại hoặc dùng tệp ngắn hơn.'
          : rawMessage,
      });
    }
  });

  // Track traffic & file download telemetry
  app.post('/api/analytics/track', (req, res) => {
    const { eventType, family } = req.body as {
      eventType?: 'visit' | 'play' | 'download' | 'ai_search';
      family?: InstrumentFamily;
    };
    const todayPoint = baselineSeries[baselineSeries.length - 1];
    if (eventType === 'visit') todayPoint.visits += 1;
    if (eventType === 'play') {
      todayPoint.plays += 1;
      if (family && familyTotals[family]) familyTotals[family].plays += 1;
    }
    if (eventType === 'download') {
      todayPoint.downloads += 1;
      if (family && familyTotals[family]) familyTotals[family].downloads += 1;
    }
    if (eventType === 'ai_search') todayPoint.aiSearches += 1;

    res.json({ ok: true });
  });

  app.get('/api/analytics/summary', (_req, res) => {
    const summary: AnalyticsSummary = {
      totalVisits: baselineSeries.reduce((acc, p) => acc + p.visits, 0),
      totalPlays: baselineSeries.reduce((acc, p) => acc + p.plays, 0),
      totalDownloads: baselineSeries.reduce((acc, p) => acc + p.downloads, 0),
      totalAiSearches: baselineSeries.reduce((acc, p) => acc + p.aiSearches, 0),
      dailySeries: baselineSeries,
      familyDownloads: (Object.keys(familyTotals) as InstrumentFamily[]).map((family) => ({
        family,
        downloads: familyTotals[family].downloads,
        plays: familyTotals[family].plays,
      })),
    };
    res.json(summary);
  });

  if (process.env.NODE_ENV !== 'production') {
    const vite = await createViteServer({
      server: {
        middlewareMode: true,
        allowedHosts: true,
        hmr: process.env.DISABLE_HMR !== 'true',
        watch: process.env.DISABLE_HMR === 'true' ? null : {},
      },
      appType: 'spa',
    });
    app.use(vite.middlewares);
  } else {
    const distPath = path.resolve(__dirname, 'dist');
    app.use(express.static(distPath));
    app.get('*', (_req, res) => {
      const indexHtml = path.join(distPath, 'index.html');
      if (fs.existsSync(indexHtml)) {
        res.sendFile(indexHtml);
      } else {
        res.status(404).send('Build not found');
      }
    });
  }

  app.listen(PORT, '0.0.0.0', () => {
    console.log(`Âm Sắc Studio server running on http://0.0.0.0:${PORT}`);
  });
}

startServer();
