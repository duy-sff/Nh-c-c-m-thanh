import type { InstrumentFamily, SampleComment, SoundSample } from '../types.ts';

export const HERO_STUDIO_IMAGE = '/src/assets/images/hero_acoustic_studio_1797564713508.jpg';

export const FAMILY_IMAGE_MAP: Record<InstrumentFamily, string> = {
  'Dây': '/src/assets/images/instrument_strings_1797564712108.jpg',
  'Phím': '/src/assets/images/instrument_piano_1797564712581.jpg',
  'Hơi': '/src/assets/images/instrument_wind_1797564712568.jpg',
  'Gõ': '/src/assets/images/instrument_percussion_1797564714296.jpg',
  'Dân tộc': '/src/assets/images/instrument_traditional_1797564714345.jpg',
};

export const INSTRUMENT_IMAGE_MAP: Record<string, string> = {
  'guitar acoustic': '/src/assets/images/guitar_acoustic_1797691970234.jpg',
  'violin cổ điển': '/src/assets/images/violin_classic_1797691967641.jpg',
  'cello dây trầm': '/src/assets/images/cello_strings_1797691970341.jpg',
  'grand piano steinway': '/src/assets/images/instrument_piano_1797564712581.jpg',
  'đàn tranh 16 dây': '/src/assets/images/dan_tranh_1797691972406.jpg',
  'sáo trúc việt nam': '/src/assets/images/sao_truc_1797691972409.jpg',
  'sáo bạc concert flute': '/src/assets/images/concert_flute_1797691972292.jpg',
  'kèn trumpet đồng': '/src/assets/images/brass_trumpet_1797691973035.jpg',
  'trống snare gỗ phong': '/src/assets/images/instrument_percussion_1797564714296.jpg',
};

export function getInstrumentImage(instrumentName: string, family: InstrumentFamily): string {
  const name = instrumentName.trim().toLowerCase();
  if (INSTRUMENT_IMAGE_MAP[name]) return INSTRUMENT_IMAGE_MAP[name];

  if (name.includes('sáo trúc') || name.includes('bamboo')) {
    return '/src/assets/images/sao_truc_1797691972409.jpg';
  }
  if (name.includes('đàn tranh') || name.includes('zither')) {
    return '/src/assets/images/dan_tranh_1797691972406.jpg';
  }
  if (name.includes('flute') || name.includes('sáo bạc')) {
    return '/src/assets/images/concert_flute_1797691972292.jpg';
  }
  if (name.includes('trumpet') || name.includes('kèn')) {
    return '/src/assets/images/brass_trumpet_1797691973035.jpg';
  }
  if (name.includes('violin') || name.includes('vi-ô-lông')) {
    return '/src/assets/images/violin_classic_1797691967641.jpg';
  }
  if (name.includes('cello')) {
    return '/src/assets/images/cello_strings_1797691970341.jpg';
  }
  if (name.includes('guitar') || name.includes('ghi-ta')) {
    return '/src/assets/images/guitar_acoustic_1797691970234.jpg';
  }
  if (name.includes('piano')) {
    return '/src/assets/images/instrument_piano_1797564712581.jpg';
  }
  if (name.includes('snare') || name.includes('trống') || name.includes('drum')) {
    return '/src/assets/images/instrument_percussion_1797564714296.jpg';
  }

  return FAMILY_IMAGE_MAP[family];
}

export const INSTRUMENT_FAMILIES: InstrumentFamily[] = [
  'Dây',
  'Phím',
  'Hơi',
  'Gõ',
  'Dân tộc',
];

interface NoteVariantSpec {
  id: string;
  pitch: string;
  frequencyHz: number;
  durationSec: number;
  labelSuffix?: string;
}

interface InstrumentBlueprint {
  instrumentName: string;
  shortName: string;
  family: InstrumentFamily;
  synthFamily: InstrumentFamily;
  variant: number;
  source: string;
  license: string;
  notes: NoteVariantSpec[];
}

const INSTRUMENT_BLUEPRINTS: InstrumentBlueprint[] = [
  {
    instrumentName: 'Guitar Acoustic',
    shortName: 'Guitar',
    family: 'Dây',
    synthFamily: 'Dây',
    variant: 1,
    source: 'Phòng thu Âm Sắc Hà Nội · Micro Neumann KM184',
    license: 'CC BY 4.0',
    notes: [
      { id: 'guitar-e3-01', pitch: 'E3', frequencyHz: 164.81, durationSec: 2.6 },
      { id: 'guitar-a3-05', pitch: 'A3', frequencyHz: 220.0, durationSec: 2.5 },
      { id: 'guitar-c4-12', pitch: 'C4', frequencyHz: 261.63, durationSec: 2.6 },
      { id: 'guitar-d4-14', pitch: 'D4', frequencyHz: 293.66, durationSec: 2.4 },
      { id: 'guitar-e4-18', pitch: 'E4', frequencyHz: 329.63, durationSec: 2.4 },
      { id: 'guitar-g4-21', pitch: 'G4', frequencyHz: 392.0, durationSec: 2.3 },
    ],
  },
  {
    instrumentName: 'Violin Cổ điển',
    shortName: 'Violin',
    family: 'Dây',
    synthFamily: 'Dây',
    variant: 2,
    source: 'Kho lưu trữ Nhạc cụ Giao hưởng · Thu không vọng',
    license: 'CC BY 4.0',
    notes: [
      { id: 'violin-g3-02', pitch: 'G3', frequencyHz: 196.0, durationSec: 2.9 },
      { id: 'violin-d4-05', pitch: 'D4', frequencyHz: 293.66, durationSec: 2.8 },
      { id: 'violin-g4-08', pitch: 'G4', frequencyHz: 392.0, durationSec: 2.8 },
      { id: 'violin-a4-11', pitch: 'A4', frequencyHz: 440.0, durationSec: 2.7 },
      { id: 'violin-e5-15', pitch: 'E5', frequencyHz: 659.25, durationSec: 2.6 },
    ],
  },
  {
    instrumentName: 'Cello Dây Trầm',
    shortName: 'Cello',
    family: 'Dây',
    synthFamily: 'Dây',
    variant: 2,
    source: 'Chamber Strings Collective · Tín hiệu sạch',
    license: 'CC BY 4.0',
    notes: [
      { id: 'cello-c2-01', pitch: 'C2', frequencyHz: 65.41, durationSec: 3.4 },
      { id: 'cello-g2-04', pitch: 'G2', frequencyHz: 98.0, durationSec: 3.2 },
      { id: 'cello-c3-09', pitch: 'C3', frequencyHz: 130.81, durationSec: 3.2 },
      { id: 'cello-d3-12', pitch: 'D3', frequencyHz: 146.83, durationSec: 3.0 },
      { id: 'cello-g3-16', pitch: 'G3', frequencyHz: 196.0, durationSec: 2.9 },
    ],
  },
  {
    instrumentName: 'Grand Piano Steinway',
    shortName: 'Grand Piano',
    family: 'Phím',
    synthFamily: 'Phím',
    variant: 1,
    source: 'Học viện Âm nhạc Quốc gia · Cặp Stereo XY',
    license: 'CC0 1.0 Public Domain',
    notes: [
      { id: 'piano-c4-01', pitch: 'C4', frequencyHz: 261.63, durationSec: 3.2 },
      { id: 'piano-d4-02', pitch: 'D4', frequencyHz: 293.66, durationSec: 3.1 },
      { id: 'piano-e4-03', pitch: 'E4', frequencyHz: 329.63, durationSec: 3.0 },
      { id: 'piano-f4-07', pitch: 'F4', frequencyHz: 349.23, durationSec: 3.0 },
      { id: 'piano-g4-09', pitch: 'G4', frequencyHz: 392.0, durationSec: 3.1 },
      { id: 'piano-a4-04', pitch: 'A4', frequencyHz: 440.0, durationSec: 3.1 },
      { id: 'piano-c5-12', pitch: 'C5', frequencyHz: 523.25, durationSec: 2.9 },
    ],
  },
  {
    instrumentName: 'Đàn Tranh 16 Dây',
    shortName: 'Đàn Tranh',
    family: 'Dân tộc',
    synthFamily: 'Dân tộc',
    variant: 1,
    source: 'Dự án Di sản Âm thanh Việt · Thu 24-bit/48kHz',
    license: 'CC BY 4.0',
    notes: [
      { id: 'dan-tranh-c4-01', pitch: 'C4', frequencyHz: 261.63, durationSec: 3.1 },
      { id: 'dan-tranh-d4-02', pitch: 'D4', frequencyHz: 293.66, durationSec: 3.0 },
      { id: 'dan-tranh-g4-05', pitch: 'G4', frequencyHz: 392.0, durationSec: 3.0 },
      { id: 'dan-tranh-a4-07', pitch: 'A4', frequencyHz: 440.0, durationSec: 2.9 },
      { id: 'dan-tranh-c5-03', pitch: 'C5', frequencyHz: 523.25, durationSec: 3.0 },
      { id: 'dan-tranh-d5-09', pitch: 'D5', frequencyHz: 587.33, durationSec: 2.8 },
    ],
  },
  {
    instrumentName: 'Sáo Trúc Việt Nam',
    shortName: 'Sáo Trúc',
    family: 'Dân tộc',
    synthFamily: 'Hơi',
    variant: 1,
    source: 'Xưởng Nhạc cụ Dân tộc Huế · Phòng thu mộc',
    license: 'CC0 1.0 Public Domain',
    notes: [
      { id: 'sao-truc-a4-02', pitch: 'A4', frequencyHz: 440.0, durationSec: 2.6 },
      { id: 'sao-truc-c5-04', pitch: 'C5', frequencyHz: 523.25, durationSec: 2.6 },
      { id: 'sao-truc-d5-06', pitch: 'D5', frequencyHz: 587.33, durationSec: 2.5 },
      { id: 'sao-truc-e5-08', pitch: 'E5', frequencyHz: 659.25, durationSec: 2.4 },
      { id: 'sao-truc-g5-10', pitch: 'G5', frequencyHz: 783.99, durationSec: 2.3 },
    ],
  },
  {
    instrumentName: 'Sáo Bạc Concert Flute',
    shortName: 'Concert Flute',
    family: 'Hơi',
    synthFamily: 'Hơi',
    variant: 1,
    source: 'Philharmonic Sample Archive · Studio Room A',
    license: 'CC BY 4.0',
    notes: [
      { id: 'flute-c5-02', pitch: 'C5', frequencyHz: 523.25, durationSec: 2.5 },
      { id: 'flute-d5-05', pitch: 'D5', frequencyHz: 587.33, durationSec: 2.4 },
      { id: 'flute-e5-09', pitch: 'E5', frequencyHz: 659.25, durationSec: 2.4 },
      { id: 'flute-g5-12', pitch: 'G5', frequencyHz: 783.99, durationSec: 2.3 },
      { id: 'flute-a5-14', pitch: 'A5', frequencyHz: 880.0, durationSec: 2.2 },
    ],
  },
  {
    instrumentName: 'Kèn Trumpet Đồng',
    shortName: 'Trumpet',
    family: 'Hơi',
    synthFamily: 'Hơi',
    variant: 2,
    source: 'Brass Lab Sài Gòn · Micro Ribbon Coles 4038',
    license: 'Studio Royalty-Free',
    notes: [
      { id: 'trumpet-c4-02', pitch: 'C4', frequencyHz: 261.63, durationSec: 2.3 },
      { id: 'trumpet-f4-06', pitch: 'F4', frequencyHz: 349.23, durationSec: 2.2 },
      { id: 'trumpet-g4-08', pitch: 'G4', frequencyHz: 392.0, durationSec: 2.2 },
      { id: 'trumpet-bb4-11', pitch: 'Bb4', frequencyHz: 466.16, durationSec: 2.2 },
      { id: 'trumpet-c5-14', pitch: 'C5', frequencyHz: 523.25, durationSec: 2.1 },
    ],
  },
  {
    instrumentName: 'Trống Snare Gỗ Phong',
    shortName: 'Maple Snare',
    family: 'Gõ',
    synthFamily: 'Gõ',
    variant: 1,
    source: 'Drum Vault Studio · Shure SM57 + Overhead',
    license: 'CC0 1.0 Public Domain',
    notes: [
      { id: 'snare-drum-01', pitch: 'C3', frequencyHz: 130.81, durationSec: 1.3, labelSuffix: '#01 (Trầm)' },
      { id: 'snare-drum-02', pitch: 'D3', frequencyHz: 146.83, durationSec: 1.2, labelSuffix: '#02' },
      { id: 'snare-drum-03', pitch: 'E3', frequencyHz: 164.81, durationSec: 1.1, labelSuffix: '#03 (Căng)' },
      { id: 'snare-drum-04', pitch: 'G3', frequencyHz: 196.0, durationSec: 1.0, labelSuffix: '#04 (Rim)' },
    ],
  },
];

export const SEED_SAMPLES: SoundSample[] = INSTRUMENT_BLUEPRINTS.flatMap((bp) =>
  bp.notes.map((n) => {
    const numMatch = n.id.match(/-(\d+)$/);
    const numTag = numMatch ? `#${numMatch[1]}` : '';
    const title = n.labelSuffix
      ? `${bp.shortName} ${n.labelSuffix}`
      : `${bp.shortName} ${n.pitch} ${numTag}`.trim();
    const encodedFam = encodeURIComponent(bp.synthFamily);
    return {
      id: n.id,
      title,
      instrumentName: bp.instrumentName,
      family: bp.family,
      pitch: n.pitch,
      frequencyHz: n.frequencyHz,
      durationSec: n.durationSec,
      audioUrl: `/api/audio/${n.id}?family=${encodedFam}&freq=${n.frequencyHz}&dur=${n.durationSec}&variant=${bp.variant}`,
      source: bp.source,
      license: bp.license,
      status: 'published' as const,
      uploaderId: 'system',
      uploaderName: 'Ban biên tập Âm Sắc',
      playCount: 0,
      downloadCount: 0,
      ratingSum: 0,
      ratingCount: 0,
      indexed: true,
    };
  })
);

export const SEED_COMMENTS: SampleComment[] = [];
