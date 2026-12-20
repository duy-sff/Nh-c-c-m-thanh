import { AuthPage } from '../components/AuthPage.tsx';
import type { InstrumentFamily } from '../types.ts';

interface AuthTemplateProps {
  initialMode?: 'login' | 'register';
  authError: string | null;
  authNotice?: string | null;
  onClearError: () => void;
  onClearNotice?: () => void;
  onModeChange?: (mode: 'login' | 'register') => void;
  onEmailLogin: (credentials: { email: string; password: string }) => Promise<void>;
  onEmailRegister: (details: {
    displayName: string;
    email: string;
    password: string;
    favoriteFamily: InstrumentFamily;
  }) => Promise<void>;
  onResetPassword: (email: string) => Promise<boolean>;
  onGoogleAuth: (registrationDetails?: {
    displayName?: string;
    favoriteFamily: InstrumentFamily;
  }) => Promise<void>;
  onGithubAuth: (registrationDetails?: {
    displayName?: string;
    favoriteFamily: InstrumentFamily;
  }) => Promise<void>;
  onAnonymousAuth: () => Promise<void>;
  onBackHome: () => void;
}

/**
 * AuthTemplate (src/templates/AuthTemplate.tsx)
 * Standalone full-screen login/registration page template.
 */
export function AuthTemplate(props: AuthTemplateProps) {
  return <AuthPage {...props} />;
}
