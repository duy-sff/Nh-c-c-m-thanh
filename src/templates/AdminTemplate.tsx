import { AdminDashboard } from '../components/AdminDashboard.tsx';
import type {
  AnalyticsSummary,
  InstrumentFamily,
  SampleComment,
  SampleStatus,
  SearchFeedback,
  SoundSample,
  UserProfile,
} from '../types.ts';

interface AdminTemplateProps {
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
    status?: SampleStatus;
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
  onRefreshAnalytics: () => Promise<void>;
}

/**
 * AdminTemplate (mirrors templates/admin.php in the MVC layout)
 * Renders AdminDashboard strictly when isAdmin is true.
 */
export function AdminTemplate(props: AdminTemplateProps) {
  if (!props.isAdmin) return null;
  return <AdminDashboard {...props} />;
}
