export type InstrumentFamily = 'Dây' | 'Phím' | 'Hơi' | 'Gõ' | 'Dân tộc';

export type SampleStatus = 'published' | 'pending' | 'unpublished' | 'rejected';

export type UserRole = 'guest' | 'user' | 'admin';

export interface UserProfile {
  uid: string;
  displayName: string;
  photoURL?: string;
  role: 'user' | 'admin';
  createdAt?: unknown;
  updatedAt?: unknown;
}

export interface SoundSample {
  id: string;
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
  uploaderId: string;
  uploaderName: string;
  playCount: number;
  downloadCount: number;
  ratingSum: number;
  ratingCount: number;
  indexed: boolean;
  createdAt?: unknown;
  updatedAt?: unknown;
}

export type QualityTag = 'Chuẩn phòng thu' | 'Ấm & tự nhiên' | 'Rõ nét' | 'Có tạp âm nhẹ';

export interface SampleComment {
  id: string;
  sampleId: string;
  authorId: string;
  authorName: string;
  rating: number;
  qualityTag: QualityTag;
  content: string;
  status: 'approved' | 'flagged' | 'hidden';
  createdAt?: unknown;
  updatedAt?: unknown;
}

export interface SearchFeedback {
  id: string;
  queryId: string;
  sampleId: string;
  sampleTitle: string;
  predictedFamily: string;
  reason: string;
  reporterId: string;
  reporterName: string;
  status: 'open' | 'resolved' | 'dismissed';
  createdAt?: unknown;
  updatedAt?: unknown;
}

export interface AIRecognitionMatch {
  sampleId: string;
  similarityScore: number;
  matchReason: string;
}

export interface AIRecognitionResult {
  queryId: string;
  predictedFamily: InstrumentFamily;
  predictedInstrument: string;
  detectedPitch: string;
  melodyNotes: string[];
  tempoDescription: string;
  timbreSummary: string;
  confidence: number;
  matches: AIRecognitionMatch[];
}

export interface DailyAnalyticsPoint {
  dayKey: string;
  label: string;
  visits: number;
  plays: number;
  downloads: number;
  aiSearches: number;
}

export interface AnalyticsSummary {
  totalVisits: number;
  totalPlays: number;
  totalDownloads: number;
  totalAiSearches: number;
  dailySeries: DailyAnalyticsPoint[];
  familyDownloads: Array<{ family: InstrumentFamily; downloads: number; plays: number }>;
}
