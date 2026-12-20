import { useEffect, useMemo, useState } from 'react';
import {
  ArrowLeft,
  CheckCircle2,
  Eye,
  EyeOff,
  Github,
  KeyRound,
  Lock,
  LogIn,
  Mail,
  ShieldCheck,
  User,
  UserPlus,
} from 'lucide-react';
import type { InstrumentFamily } from '../types.ts';
import { HERO_STUDIO_IMAGE, INSTRUMENT_FAMILIES } from '../data/seedCatalog.ts';
import { BrandLogo, InstrumentEmblem } from './BrandLogo.tsx';

type AuthMode = 'login' | 'register' | 'reset';

interface AuthPageProps {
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

function getPasswordStrength(pw: string): { label: string; score: number; color: string } {
  if (!pw) return { label: '', score: 0, color: 'bg-slate-200' };
  let score = 0;
  if (pw.length >= 6) score += 1;
  if (pw.length >= 8) score += 1;
  if (/[A-Z]/.test(pw) && /[a-z]/.test(pw)) score += 1;
  if (/\d/.test(pw) || /[^A-Za-z0-9]/.test(pw)) score += 1;

  if (score <= 1) return { label: 'Yếu (nên dùng từ 8 ký tự, kèm số)', score: 1, color: 'bg-red-500' };
  if (score === 2) return { label: 'Trung bình', score: 2, color: 'bg-amber-500' };
  if (score === 3) return { label: 'Khá mạnh', score: 3, color: 'bg-emerald-500' };
  return { label: 'Mạnh', score: 4, color: 'bg-emerald-600' };
}

function GoogleMark() {
  return (
    <svg className="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
      <path
        fill="#4285F4"
        d="M23.745 12.27c0-.79-.07-1.54-.19-2.27h-11.3v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"
      />
      <path
        fill="#34A853"
        d="M12.255 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96h-3.98v3.09C3.515 21.3 7.565 24 12.255 24z"
      />
      <path
        fill="#FBBC05"
        d="M5.525 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62h-3.98a11.86 11.86 0 000 10.76l3.98-3.09z"
      />
      <path
        fill="#EA4335"
        d="M12.255 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C18.205 1.19 15.495 0 12.255 0c-4.69 0-8.74 2.7-10.71 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z"
      />
    </svg>
  );
}

/**
 * Standalone full-screen Login / Registration / Password Reset page.
 * Rendered completely outside LayoutTemplate so users transition onto a dedicated page.
 */
export function AuthPage({
  initialMode = 'login',
  authError,
  authNotice,
  onClearError,
  onClearNotice,
  onModeChange,
  onEmailLogin,
  onEmailRegister,
  onResetPassword,
  onGoogleAuth,
  onGithubAuth,
  onAnonymousAuth,
  onBackHome,
}: AuthPageProps) {
  const [mode, setMode] = useState<AuthMode>(initialMode);
  const [displayName, setDisplayName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [showConfirmPassword, setShowConfirmPassword] = useState(false);
  const [favoriteFamily, setFavoriteFamily] = useState<InstrumentFamily>('Dây');
  const [acceptedTerms, setAcceptedTerms] = useState(true);
  const [submittingAction, setSubmittingAction] = useState<
    null | 'email' | 'google' | 'github' | 'guest' | 'reset'
  >(null);
  const [localError, setLocalError] = useState<string | null>(null);
  const [localNotice, setLocalNotice] = useState<string | null>(null);
  const [imgFailed, setImgFailed] = useState(false);

  useEffect(() => {
    setMode(initialMode);
  }, [initialMode]);

  const switchMode = (next: AuthMode) => {
    setMode(next);
    setLocalError(null);
    setLocalNotice(null);
    onClearError();
    onClearNotice?.();
    if (next === 'login' || next === 'register') {
      onModeChange?.(next);
    }
  };

  const strength = useMemo(() => getPasswordStrength(password), [password]);
  const isBusy = submittingAction !== null;

  const handleEmailLoginSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLocalError(null);
    setLocalNotice(null);
    onClearError();
    onClearNotice?.();

    const cleanEmail = email.trim();
    if (!cleanEmail || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(cleanEmail)) {
      setLocalError('Vui lòng nhập địa chỉ email hợp lệ.');
      return;
    }
    if (!password || password.length < 6) {
      setLocalError('Vui lòng nhập mật khẩu (tối thiểu 6 ký tự).');
      return;
    }

    setSubmittingAction('email');
    try {
      await onEmailLogin({ email: cleanEmail, password });
    } finally {
      setSubmittingAction(null);
    }
  };

  const handleEmailRegisterSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLocalError(null);
    setLocalNotice(null);
    onClearError();
    onClearNotice?.();

    const cleanName = displayName.trim();
    const cleanEmail = email.trim();

    if (!cleanName || cleanName.length < 2) {
      setLocalError('Vui lòng nhập tên hiển thị hoặc nghệ danh (tối thiểu 2 ký tự).');
      return;
    }
    if (!cleanEmail || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(cleanEmail)) {
      setLocalError('Vui lòng nhập địa chỉ email hợp lệ.');
      return;
    }
    if (password.length < 6) {
      setLocalError('Mật khẩu bắt buộc phải có tối thiểu 6 ký tự.');
      return;
    }
    if (password !== confirmPassword) {
      setLocalError('Mật khẩu xác nhận không khớp. Vui lòng nhập lại.');
      return;
    }
    if (!acceptedTerms) {
      setLocalError('Vui lòng xác nhận đồng ý quy định chia sẻ âm mẫu cộng đồng.');
      return;
    }

    setSubmittingAction('email');
    try {
      await onEmailRegister({
        displayName: cleanName,
        email: cleanEmail,
        password,
        favoriteFamily,
      });
    } finally {
      setSubmittingAction(null);
    }
  };

  const handleResetSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLocalError(null);
    setLocalNotice(null);
    onClearError();
    onClearNotice?.();

    const cleanEmail = email.trim();
    if (!cleanEmail || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(cleanEmail)) {
      setLocalError('Vui lòng nhập địa chỉ email đã đăng ký để nhận liên kết đặt lại mật khẩu.');
      return;
    }

    setSubmittingAction('reset');
    try {
      const ok = await onResetPassword(cleanEmail);
      if (ok) {
        setLocalNotice(
          `Đã gửi liên kết đặt lại mật khẩu tới ${cleanEmail}. Vui lòng kiểm tra hộp thư đến (hoặc thư rác).`
        );
      }
    } finally {
      setSubmittingAction(null);
    }
  };

  const handleGoogleClick = async () => {
    setLocalError(null);
    setLocalNotice(null);
    onClearError();
    onClearNotice?.();
    setSubmittingAction('google');
    try {
      await onGoogleAuth(
        mode === 'register'
          ? { displayName: displayName.trim() || undefined, favoriteFamily }
          : undefined
      );
    } finally {
      setSubmittingAction(null);
    }
  };

  const handleGithubClick = async () => {
    setLocalError(null);
    setLocalNotice(null);
    onClearError();
    onClearNotice?.();
    setSubmittingAction('github');
    try {
      await onGithubAuth(
        mode === 'register'
          ? { displayName: displayName.trim() || undefined, favoriteFamily }
          : undefined
      );
    } finally {
      setSubmittingAction(null);
    }
  };

  const handleGuestClick = async () => {
    setLocalError(null);
    setLocalNotice(null);
    onClearError();
    onClearNotice?.();
    setSubmittingAction('guest');
    try {
      await onAnonymousAuth();
    } finally {
      setSubmittingAction(null);
    }
  };

  const displayError = localError || authError;
  const displayNotice = localNotice || authNotice;

  return (
    <div className="min-h-screen w-full bg-[#F8FAFC] grid grid-cols-1 lg:grid-cols-12">
      {/* Left Acoustic Studio Visual Panel (desktop full-height, compact banner on mobile) */}
      <aside className="lg:col-span-5 relative bg-slate-950 text-white flex flex-col justify-between p-6 sm:p-10 lg:p-12 overflow-hidden">
        {!imgFailed && (
          <img
            src={HERO_STUDIO_IMAGE}
            alt="Phòng thu âm thanh nhạc cụ Âm Sắc Studio"
            referrerPolicy="no-referrer"
            onError={() => setImgFailed(true)}
            className="absolute inset-0 w-full h-full object-cover opacity-40"
          />
        )}
        <div className="absolute inset-0 bg-gradient-to-b from-slate-950/75 via-slate-900/75 to-slate-950/95" />

        <div className="relative z-10 flex items-center justify-between gap-4">
          <button
            type="button"
            onClick={onBackHome}
            className="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-medium text-white transition-colors"
          >
            <ArrowLeft className="w-3.5 h-3.5" />
            Về trang chủ
          </button>

          <button
            type="button"
            onClick={onBackHome}
            className="inline-flex items-center gap-2 text-base font-bold tracking-tight"
          >
            <BrandLogo size={30} />
            <span>Âm Sắc Studio</span>
          </button>
        </div>

        <div className="relative z-10 space-y-4 my-8 lg:my-0">
          <p className="text-xs font-semibold uppercase tracking-wider text-amber-400">
            Kho âm mẫu nhạc cụ &amp; AI nhận diện giai điệu
          </p>
          <h2 className="text-2xl sm:text-3xl lg:text-4xl font-bold tracking-tight leading-tight">
            {mode === 'register'
              ? 'Tạo tài khoản và đóng góp âm sắc của riêng bạn'
              : mode === 'reset'
                ? 'Khôi phục quyền truy cập tài khoản nhanh chóng'
                : 'Đăng nhập để khám phá đầy đủ kho âm thanh'}
          </h2>
          <p className="text-sm text-slate-300 leading-relaxed max-w-md">
            Hỗ trợ đăng ký và đăng nhập linh hoạt bằng Email &amp; Mật khẩu, Google, GitHub hoặc trải nghiệm nhanh với tư cách Khách.
          </p>
        </div>

        <div className="relative z-10 hidden sm:flex flex-col gap-2.5 pt-6 border-t border-white/15 text-xs text-slate-200">
          <div className="flex items-center gap-2.5">
            <CheckCircle2 className="w-4 h-4 text-amber-400 shrink-0" />
            <span>Tài khoản Email luôn được bảo vệ bằng mật khẩu riêng</span>
          </div>
          <div className="flex items-center gap-2.5">
            <CheckCircle2 className="w-4 h-4 text-amber-400 shrink-0" />
            <span>Đánh giá 1–5 sao, bình luận và đóng góp nốt mẫu vào kho</span>
          </div>
          <div className="flex items-center gap-2.5">
            <ShieldCheck className="w-4 h-4 text-amber-400 shrink-0" />
            <span>Tự động phân quyền Người dùng / Quản trị viên bảo mật</span>
          </div>
        </div>
      </aside>

      {/* Right Full-Height Auth Form Column */}
      <main className="lg:col-span-7 flex flex-col justify-center items-center px-5 py-8 sm:px-10 lg:px-16 bg-white">
        <div className="w-full max-w-lg space-y-6">
          {/* Header & Segmented Switch */}
          <div className="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 border-b border-slate-200 pb-5">
            <div>
              <h1 id="auth-page-heading" className="text-2xl font-bold text-slate-900">
                {mode === 'login'
                  ? 'Đăng nhập'
                  : mode === 'register'
                    ? 'Đăng ký tài khoản'
                    : 'Quên mật khẩu'}
              </h1>
              <p className="text-sm text-slate-600 mt-1">
                {mode === 'login'
                  ? 'Chọn phương thức đăng nhập phù hợp với tài khoản của bạn.'
                  : mode === 'register'
                    ? 'Tài khoản đăng ký bằng Email bắt buộc thiết lập mật khẩu riêng.'
                    : 'Nhập email đã đăng ký để nhận liên kết tạo mật khẩu mới.'}
              </p>
            </div>

            {mode !== 'reset' && (
              <div className="flex items-center gap-1 p-1 bg-slate-100 rounded-lg shrink-0 self-start">
                <button
                  type="button"
                  onClick={() => switchMode('login')}
                  className={`px-3.5 py-1.5 text-xs font-semibold rounded-md transition-colors whitespace-nowrap ${
                    mode === 'login'
                      ? 'bg-white text-slate-900 shadow-sm'
                      : 'text-slate-600 hover:text-slate-900'
                  }`}
                >
                  Đăng nhập
                </button>
                <button
                  type="button"
                  onClick={() => switchMode('register')}
                  className={`px-3.5 py-1.5 text-xs font-semibold rounded-md transition-colors whitespace-nowrap ${
                    mode === 'register'
                      ? 'bg-white text-slate-900 shadow-sm'
                      : 'text-slate-600 hover:text-slate-900'
                  }`}
                >
                  Đăng ký
                </button>
              </div>
            )}
          </div>

          {/* Alerts */}
          {displayError && (
            <div
              role="alert"
              className="px-4 py-3 bg-red-50 border border-red-200 text-red-900 text-sm rounded-lg leading-relaxed"
            >
              {displayError}
            </div>
          )}

          {displayNotice && (
            <div
              role="status"
              className="px-4 py-3 bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm rounded-lg leading-relaxed"
            >
              {displayNotice}
            </div>
          )}

          {/* LOGIN FORM */}
          {mode === 'login' && (
            <form onSubmit={handleEmailLoginSubmit} className="space-y-4">
              <div>
                <label
                  htmlFor="login-email"
                  className="block text-xs font-semibold text-slate-700 mb-1.5"
                >
                  Email
                </label>
                <div className="relative">
                  <Mail className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                  <input
                    id="login-email"
                    type="email"
                    autoComplete="email"
                    required
                    value={email}
                    onChange={(e) => setEmail(e.target.value)}
                    placeholder="ten@example.com"
                    className="w-full pl-10 pr-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-900"
                  />
                </div>
              </div>

              <div>
                <div className="flex items-center justify-between mb-1.5">
                  <label
                    htmlFor="login-password"
                    className="block text-xs font-semibold text-slate-700"
                  >
                    Mật khẩu
                  </label>
                  <button
                    type="button"
                    onClick={() => switchMode('reset')}
                    className="text-xs font-medium text-amber-800 hover:underline"
                  >
                    Quên mật khẩu?
                  </button>
                </div>
                <div className="relative">
                  <Lock className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                  <input
                    id="login-password"
                    type={showPassword ? 'text' : 'password'}
                    autoComplete="current-password"
                    required
                    minLength={6}
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    placeholder="Nhập mật khẩu của bạn"
                    className="w-full pl-10 pr-10 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-900"
                  />
                  <button
                    type="button"
                    onClick={() => setShowPassword((prev) => !prev)}
                    aria-label={showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'}
                    className="p-1.5 text-slate-500 hover:text-slate-800 absolute right-2 top-1/2 -translate-y-1/2 rounded"
                  >
                    {showPassword ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                  </button>
                </div>
              </div>

              <button
                type="submit"
                disabled={isBusy}
                className="w-full inline-flex items-center justify-center gap-2 px-5 py-3 text-sm font-semibold bg-slate-900 text-white rounded-lg hover:bg-slate-800 disabled:opacity-50 transition-colors"
              >
                <LogIn className="w-4 h-4" />
                {submittingAction === 'email' ? 'Đang đăng nhập...' : 'Đăng nhập bằng Email'}
              </button>
            </form>
          )}

          {/* REGISTER FORM */}
          {mode === 'register' && (
            <form onSubmit={handleEmailRegisterSubmit} className="space-y-4">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label
                    htmlFor="reg-display-name"
                    className="block text-xs font-semibold text-slate-700 mb-1.5"
                  >
                    Tên hiển thị / Nghệ danh
                  </label>
                  <div className="relative">
                    <User className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input
                      id="reg-display-name"
                      type="text"
                      required
                      maxLength={80}
                      value={displayName}
                      onChange={(e) => setDisplayName(e.target.value)}
                      placeholder="Nguyễn Minh Quân"
                      className="w-full pl-10 pr-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-900"
                    />
                  </div>
                </div>

                <div>
                  <label
                    htmlFor="reg-email"
                    className="block text-xs font-semibold text-slate-700 mb-1.5"
                  >
                    Email
                  </label>
                  <div className="relative">
                    <Mail className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input
                      id="reg-email"
                      type="email"
                      autoComplete="email"
                      required
                      value={email}
                      onChange={(e) => setEmail(e.target.value)}
                      placeholder="ten@example.com"
                      className="w-full pl-10 pr-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-900"
                    />
                  </div>
                </div>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label
                    htmlFor="reg-password"
                    className="block text-xs font-semibold text-slate-700 mb-1.5"
                  >
                    Mật khẩu <span className="text-red-600">*</span>
                  </label>
                  <div className="relative">
                    <Lock className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input
                      id="reg-password"
                      type={showPassword ? 'text' : 'password'}
                      autoComplete="new-password"
                      required
                      minLength={6}
                      value={password}
                      onChange={(e) => setPassword(e.target.value)}
                      placeholder="Tối thiểu 6 ký tự"
                      className="w-full pl-10 pr-10 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-900"
                    />
                    <button
                      type="button"
                      onClick={() => setShowPassword((prev) => !prev)}
                      aria-label={showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'}
                      className="p-1.5 text-slate-500 hover:text-slate-800 absolute right-2 top-1/2 -translate-y-1/2 rounded"
                    >
                      {showPassword ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                    </button>
                  </div>
                </div>

                <div>
                  <label
                    htmlFor="reg-confirm-password"
                    className="block text-xs font-semibold text-slate-700 mb-1.5"
                  >
                    Xác nhận mật khẩu <span className="text-red-600">*</span>
                  </label>
                  <div className="relative">
                    <Lock className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input
                      id="reg-confirm-password"
                      type={showConfirmPassword ? 'text' : 'password'}
                      autoComplete="new-password"
                      required
                      minLength={6}
                      value={confirmPassword}
                      onChange={(e) => setConfirmPassword(e.target.value)}
                      placeholder="Nhập lại mật khẩu"
                      className="w-full pl-10 pr-10 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-900"
                    />
                    <button
                      type="button"
                      onClick={() => setShowConfirmPassword((prev) => !prev)}
                      aria-label={showConfirmPassword ? 'Ẩn mật khẩu xác nhận' : 'Hiện mật khẩu xác nhận'}
                      className="p-1.5 text-slate-500 hover:text-slate-800 absolute right-2 top-1/2 -translate-y-1/2 rounded"
                    >
                      {showConfirmPassword ? (
                        <EyeOff className="w-4 h-4" />
                      ) : (
                        <Eye className="w-4 h-4" />
                      )}
                    </button>
                  </div>
                </div>
              </div>

              {password && (
                <div className="space-y-1">
                  <div className="grid grid-cols-4 gap-1.5">
                    {[1, 2, 3, 4].map((lvl) => (
                      <div
                        key={lvl}
                        className={`h-1.5 rounded-full transition-colors ${
                          lvl <= strength.score ? strength.color : 'bg-slate-200'
                        }`}
                      />
                    ))}
                  </div>
                  <p className="text-xs text-slate-500">Độ mạnh mật khẩu: {strength.label}</p>
                </div>
              )}

              <div>
                <span className="block text-xs font-semibold text-slate-700 mb-1.5">
                  Họ nhạc cụ bạn quan tâm
                </span>
                <div className="grid grid-cols-3 sm:grid-cols-5 gap-2">
                  {INSTRUMENT_FAMILIES.map((fam) => (
                    <button
                      key={fam}
                      type="button"
                      onClick={() => setFavoriteFamily(fam)}
                      className={`flex items-center justify-center gap-1.5 px-2.5 py-2 text-xs font-medium rounded-lg border transition-colors ${
                        favoriteFamily === fam
                          ? 'border-amber-700 bg-amber-50 text-amber-900'
                          : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                      }`}
                    >
                      <InstrumentEmblem family={fam} className="w-3.5 h-3.5 shrink-0" />
                      <span className="truncate">{fam}</span>
                    </button>
                  ))}
                </div>
              </div>

              <label className="flex items-start gap-2.5 text-xs text-slate-600 cursor-pointer pt-0.5">
                <input
                  type="checkbox"
                  checked={acceptedTerms}
                  onChange={(e) => setAcceptedTerms(e.target.checked)}
                  className="mt-0.5 rounded border-slate-300"
                />
                <span>
                  Tôi đồng ý tuân thủ quy định bản quyền âm mẫu (CC BY / CC0) và quy chuẩn đánh giá chất lượng âm thanh trên Âm Sắc Studio.
                </span>
              </label>

              <button
                type="submit"
                disabled={isBusy}
                className="w-full inline-flex items-center justify-center gap-2 px-5 py-3 text-sm font-semibold bg-amber-700 text-white rounded-lg hover:bg-amber-800 disabled:opacity-50 transition-colors"
              >
                <UserPlus className="w-4 h-4" />
                {submittingAction === 'email' ? 'Đang tạo tài khoản...' : 'Tạo tài khoản mới'}
              </button>
            </form>
          )}

          {/* PASSWORD RESET FORM */}
          {mode === 'reset' && (
            <form onSubmit={handleResetSubmit} className="space-y-4">
              <div>
                <label
                  htmlFor="reset-email"
                  className="block text-xs font-semibold text-slate-700 mb-1.5"
                >
                  Email đã đăng ký
                </label>
                <div className="relative">
                  <Mail className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                  <input
                    id="reset-email"
                    type="email"
                    autoComplete="email"
                    required
                    value={email}
                    onChange={(e) => setEmail(e.target.value)}
                    placeholder="ten@example.com"
                    className="w-full pl-10 pr-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-900"
                  />
                </div>
              </div>

              <button
                type="submit"
                disabled={isBusy}
                className="w-full inline-flex items-center justify-center gap-2 px-5 py-3 text-sm font-semibold bg-slate-900 text-white rounded-lg hover:bg-slate-800 disabled:opacity-50 transition-colors"
              >
                <KeyRound className="w-4 h-4" />
                {submittingAction === 'reset'
                  ? 'Đang gửi liên kết...'
                  : 'Gửi liên kết đặt lại mật khẩu'}
              </button>

              <button
                type="button"
                onClick={() => switchMode('login')}
                className="w-full inline-flex items-center justify-center gap-1.5 text-xs font-medium text-slate-600 hover:text-slate-900 py-2"
              >
                <ArrowLeft className="w-3.5 h-3.5" />
                Quay lại trang Đăng nhập
              </button>
            </form>
          )}

          {/* OTHER PROVIDERS */}
          {mode !== 'reset' && (
            <div className="space-y-4 pt-1">
              <div className="relative flex items-center justify-center">
                <div className="w-full border-t border-slate-200" />
                <span className="absolute bg-white px-3 text-xs font-medium text-slate-500">
                  Hoặc {mode === 'login' ? 'đăng nhập' : 'đăng ký'} nhanh với
                </span>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <button
                  type="button"
                  disabled={isBusy}
                  onClick={handleGoogleClick}
                  className="inline-flex items-center justify-center gap-2 px-3.5 py-2.5 text-sm font-medium bg-white border border-slate-300 text-slate-800 rounded-lg hover:bg-slate-50 disabled:opacity-50 transition-colors"
                >
                  <GoogleMark />
                  <span>{submittingAction === 'google' ? 'Đang nối...' : 'Google'}</span>
                </button>

                <button
                  type="button"
                  disabled={isBusy}
                  onClick={handleGithubClick}
                  className="inline-flex items-center justify-center gap-2 px-3.5 py-2.5 text-sm font-medium bg-white border border-slate-300 text-slate-800 rounded-lg hover:bg-slate-50 disabled:opacity-50 transition-colors"
                >
                  <Github className="w-4 h-4 shrink-0" />
                  <span>{submittingAction === 'github' ? 'Đang nối...' : 'GitHub'}</span>
                </button>

                <button
                  type="button"
                  disabled={isBusy}
                  onClick={handleGuestClick}
                  className="inline-flex items-center justify-center gap-2 px-3.5 py-2.5 text-sm font-medium bg-slate-100 border border-slate-200 text-slate-800 rounded-lg hover:bg-slate-200 disabled:opacity-50 transition-colors"
                >
                  <User className="w-4 h-4 shrink-0" />
                  <span>{submittingAction === 'guest' ? 'Đang vào...' : 'Khách'}</span>
                </button>
              </div>
              <p className="text-[11px] text-center text-slate-500">
                Vào nhanh với tư cách <strong>Khách</strong>: chỉ xem và nghe kho âm thanh (không dùng Nhận diện AI, So sánh A/B, Đánh giá &amp; Đóng góp).
              </p>

              <p className="text-xs text-center text-slate-500 pt-1">
                {mode === 'login' ? (
                  <>
                    Chưa có tài khoản?{' '}
                    <button
                      type="button"
                      onClick={() => switchMode('register')}
                      className="font-semibold text-amber-800 hover:underline"
                    >
                      Đăng ký ngay
                    </button>
                  </>
                ) : (
                  <>
                    Đã có tài khoản?{' '}
                    <button
                      type="button"
                      onClick={() => switchMode('login')}
                      className="font-semibold text-slate-900 hover:underline"
                    >
                      Đăng nhập ngay
                    </button>
                  </>
                )}
              </p>
            </div>
          )}
        </div>
      </main>
    </div>
  );
}
