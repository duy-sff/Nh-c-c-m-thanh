import { useState } from 'react';
import { ArrowLeft, CheckCircle2, LogIn, Music2, ShieldCheck, UserPlus } from 'lucide-react';
import type { InstrumentFamily } from '../types.ts';
import { HERO_STUDIO_IMAGE, INSTRUMENT_FAMILIES } from '../data/seedCatalog.ts';
import { BrandLogo, InstrumentEmblem } from './BrandLogo.tsx';

interface AuthPageProps {
  initialMode?: 'login' | 'register';
  authError: string | null;
  onClearError: () => void;
  onGoogleLogin: () => Promise<void>;
  onGoogleRegister: (details: { displayName: string; favoriteFamily: InstrumentFamily }) => Promise<void>;
  onBackHome: () => void;
}

export function AuthPage({
  initialMode = 'login',
  authError,
  onClearError,
  onGoogleLogin,
  onGoogleRegister,
  onBackHome,
}: AuthPageProps) {
  const [mode, setMode] = useState<'login' | 'register'>(initialMode);
  const [displayName, setDisplayName] = useState('');
  const [favoriteFamily, setFavoriteFamily] = useState<InstrumentFamily>('Dây');
  const [acceptedTerms, setAcceptedTerms] = useState(true);
  const [submitting, setSubmitting] = useState(false);
  const [localValidationError, setLocalValidationError] = useState<string | null>(null);
  const [imgFailed, setImgFailed] = useState(false);

  const handleLoginClick = async () => {
    setLocalValidationError(null);
    onClearError();
    setSubmitting(true);
    try {
      await onGoogleLogin();
    } finally {
      setSubmitting(false);
    }
  };

  const handleRegisterSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLocalValidationError(null);
    onClearError();

    if (!displayName.trim()) {
      setLocalValidationError('Vui lòng nhập tên hiển thị hoặc nghệ danh của bạn.');
      return;
    }
    if (!acceptedTerms) {
      setLocalValidationError('Vui lòng xác nhận đồng ý quy định chia sẻ âm mẫu cộng đồng.');
      return;
    }

    setSubmitting(true);
    try {
      await onGoogleRegister({
        displayName: displayName.trim(),
        favoriteFamily,
      });
    } finally {
      setSubmitting(false);
    }
  };

  const displayError = localValidationError || authError;

  return (
    <section
      aria-labelledby="auth-page-heading"
      className="bg-white border border-slate-200 rounded-xl overflow-hidden grid grid-cols-1 lg:grid-cols-12 items-stretch"
    >
      {/* Left Studio Visual Column */}
      <div className="lg:col-span-5 relative bg-slate-900 min-h-[260px] flex flex-col justify-between p-8 text-white">
        {!imgFailed && (
          <img
            src={HERO_STUDIO_IMAGE}
            alt="Phòng thu âm thanh nhạc cụ Âm Sắc Studio"
            referrerPolicy="no-referrer"
            onError={() => setImgFailed(true)}
            className="absolute inset-0 w-full h-full object-cover opacity-45"
          />
        )}
        <div className="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-900/70 to-slate-900/60" />

        <div className="relative z-10 space-y-4">
          <button
            type="button"
            onClick={onBackHome}
            className="inline-flex items-center gap-1.5 text-xs font-medium text-slate-200 hover:text-white transition-colors"
          >
            <ArrowLeft className="w-3.5 h-3.5" />
            Quay lại trang chủ
          </button>

          <div className="flex items-center gap-2.5 pt-2">
            <BrandLogo size={34} />
            <span className="text-xl font-bold tracking-tight">Âm Sắc Studio</span>
          </div>

          <p className="text-sm text-slate-200 leading-relaxed max-w-sm">
            Tham gia cộng đồng lưu trữ âm mẫu nhạc cụ chuẩn phòng thu, tìm kiếm bằng AI nhận diện giai điệu và đánh giá chất lượng âm thanh.
          </p>
        </div>

        <div className="relative z-10 space-y-2.5 pt-8 border-t border-white/15 text-xs text-slate-200">
          <div className="flex items-center gap-2">
            <CheckCircle2 className="w-4 h-4 text-amber-400 shrink-0" />
            <span>Tải lên âm mẫu đóng góp vào kho thư viện</span>
          </div>
          <div className="flex items-center gap-2">
            <CheckCircle2 className="w-4 h-4 text-amber-400 shrink-0" />
            <span>Đánh giá 1–5 sao, bình luận và báo lỗi nhận diện AI</span>
          </div>
          <div className="flex items-center gap-2">
            <ShieldCheck className="w-4 h-4 text-amber-400 shrink-0" />
            <span>Phân quyền bảo mật tự động theo vai trò tài khoản</span>
          </div>
        </div>
      </div>

      {/* Right Auth Form Column */}
      <div className="lg:col-span-7 p-6 sm:p-10 flex flex-col justify-center space-y-6">
        <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-200 pb-4">
          <div>
            <h1 id="auth-page-heading" className="text-2xl font-bold text-slate-900">
              {mode === 'login' ? 'Đăng nhập tài khoản' : 'Đăng ký thành viên mới'}
            </h1>
            <p className="text-sm text-slate-600 mt-1">
              {mode === 'login'
                ? 'Truy cập đầy đủ tính năng bình luận, đóng góp mẫu và quản trị (nếu được cấp quyền).'
                : 'Tạo hồ sơ người dùng Âm Sắc Studio bằng tài khoản Google của bạn.'}
            </p>
          </div>

          {/* Segmented Mode Switch */}
          <div className="flex items-center gap-1 p-1 bg-slate-100 rounded-lg shrink-0 self-start">
            <button
              type="button"
              onClick={() => {
                setMode('login');
                setLocalValidationError(null);
                onClearError();
              }}
              className={`px-3.5 py-1.5 text-xs font-medium rounded-md transition-colors whitespace-nowrap ${
                mode === 'login'
                  ? 'bg-white text-slate-900 shadow-sm'
                  : 'text-slate-600 hover:text-slate-900'
              }`}
            >
              Đăng nhập
            </button>
            <button
              type="button"
              onClick={() => {
                setMode('register');
                setLocalValidationError(null);
                onClearError();
              }}
              className={`px-3.5 py-1.5 text-xs font-medium rounded-md transition-colors whitespace-nowrap ${
                mode === 'register'
                  ? 'bg-white text-slate-900 shadow-sm'
                  : 'text-slate-600 hover:text-slate-900'
              }`}
            >
              Đăng ký
            </button>
          </div>
        </div>

        {displayError && (
          <div
            role="alert"
            className="px-4 py-3 bg-red-50 border border-red-200 text-red-900 text-sm rounded-lg"
          >
            {displayError}
          </div>
        )}

        {mode === 'login' ? (
          <div className="space-y-6">
            <div className="border border-slate-200 rounded-xl p-5 bg-slate-50/70 space-y-3">
              <div className="flex items-center gap-2 text-sm font-semibold text-slate-900">
                <Music2 className="w-4 h-4 text-amber-700" />
                <span>Xác thực nhanh bằng Google</span>
              </div>
              <p className="text-xs text-slate-600 leading-relaxed">
                Hệ thống tự động nhận diện phân quyền <strong>Người dùng</strong> hoặc <strong>Quản trị viên (Admin)</strong> dựa trên hồ sơ đã được cấp phép. Nếu tài khoản của bạn thuộc quyền Admin, trang Quản trị sẽ tự động xuất hiện trên thanh điều hướng sau khi đăng nhập.
              </p>
            </div>

            <button
              type="button"
              disabled={submitting}
              onClick={handleLoginClick}
              className="w-full inline-flex items-center justify-center gap-2.5 px-5 py-3 text-sm font-semibold bg-slate-900 text-white rounded-lg hover:bg-slate-800 disabled:opacity-50 transition-colors"
            >
              <LogIn className="w-4 h-4" />
              {submitting ? 'Đang kết nối Google...' : 'Đăng nhập bằng Google'}
            </button>

            <p className="text-xs text-center text-slate-500">
              Chưa có hồ sơ thành viên?{' '}
              <button
                type="button"
                onClick={() => setMode('register')}
                className="font-semibold text-amber-800 hover:underline"
              >
                Chuyển sang Đăng ký
              </button>
            </p>
          </div>
        ) : (
          <form onSubmit={handleRegisterSubmit} className="space-y-4">
            <div>
              <label
                htmlFor="reg-display-name"
                className="block text-xs font-semibold text-slate-700 mb-1.5"
              >
                Tên hiển thị / Nghệ danh
              </label>
              <input
                id="reg-display-name"
                type="text"
                required
                maxLength={80}
                value={displayName}
                onChange={(e) => setDisplayName(e.target.value)}
                placeholder="Ví dụ: Nguyễn Minh Quân"
                className="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-900"
              />
            </div>

            <div>
              <span className="block text-xs font-semibold text-slate-700 mb-1.5">
                Họ nhạc cụ bạn quan tâm nhất
              </span>
              <div className="grid grid-cols-2 sm:grid-cols-5 gap-2">
                {INSTRUMENT_FAMILIES.map((fam) => (
                  <button
                    key={fam}
                    type="button"
                    onClick={() => setFavoriteFamily(fam)}
                    className={`flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-medium rounded-lg border transition-colors ${
                      favoriteFamily === fam
                        ? 'border-amber-700 bg-amber-50 text-amber-900'
                        : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                    }`}
                  >
                    <InstrumentEmblem family={fam} className="w-3.5 h-3.5" />
                    <span>{fam}</span>
                  </button>
                ))}
              </div>
            </div>

            <label className="flex items-start gap-2.5 text-xs text-slate-600 cursor-pointer pt-1">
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
              disabled={submitting}
              className="w-full inline-flex items-center justify-center gap-2.5 px-5 py-3 text-sm font-semibold bg-amber-700 text-white rounded-lg hover:bg-amber-800 disabled:opacity-50 transition-colors"
            >
              <UserPlus className="w-4 h-4" />
              {submitting ? 'Đang tạo tài khoản...' : 'Hoàn tất đăng ký với Google'}
            </button>

            <p className="text-xs text-center text-slate-500">
              Đã có tài khoản?{' '}
              <button
                type="button"
                onClick={() => setMode('login')}
                className="font-semibold text-slate-900 hover:underline"
              >
                Đăng nhập ngay
              </button>
            </p>
          </form>
        )}
      </div>
    </section>
  );
}
