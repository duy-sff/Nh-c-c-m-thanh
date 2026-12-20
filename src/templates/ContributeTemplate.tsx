import { ContributeSamplePanel } from '../components/ContributeSamplePanel.tsx';
import type { InstrumentFamily, SoundSample } from '../types.ts';

interface ContributeTemplateProps {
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

/**
 * ContributeTemplate (src/templates/ContributeTemplate.tsx)
 * Wrapper template for user sample contribution workflow.
 */
export function ContributeTemplate(props: ContributeTemplateProps) {
  return <ContributeSamplePanel {...props} />;
}
