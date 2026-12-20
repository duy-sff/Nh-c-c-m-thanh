import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { Lock } from 'lucide-react';
import { onAuthStateChanged, type User as FirebaseUser } from 'firebase/auth';
import {
  collection,
  deleteDoc,
  doc,
  getDoc,
  getDocs,
  increment,
  limit,
  orderBy,
  query,
  serverTimestamp,
  setDoc,
  updateDoc,
  where,
  writeBatch,
} from 'firebase/firestore';
import {
  auth,
  BOOTSTRAPPED_ADMIN_EMAIL,
  db,
  handleFirestoreError,
  OperationType,
} from './lib/firebase.ts';
import { SEED_COMMENTS, SEED_SAMPLES } from './data/seedCatalog.ts';
import type {
  AnalyticsSummary,
  InstrumentFamily,
  QualityTag,
  SampleComment,
  SampleStatus,
  SearchFeedback,
  SoundSample,
  UserProfile,
} from './types.ts';
import type {
  CompareSourceMode,
  ExternalCompareFile,
} from './components/ABComparePanel.tsx';
import { SampleDetailDrawer } from './components/SampleDetailDrawer.tsx';
import { AuthController } from './Controllers/AuthController.ts';
import { WebController, type ActiveSection } from './Controllers/WebController.ts';
import { UserModel } from './Models/UserModel.ts';
import { AnalyticsService } from './Services/AnalyticsService.ts';
import { AudioStorageService } from './Services/AudioStorageService.ts';
import { LayoutTemplate } from './templates/LayoutTemplate.tsx';
import { HomeTemplate } from './templates/HomeTemplate.tsx';
import { BrowseLibraryTemplate } from './templates/BrowseLibraryTemplate.tsx';
import { SearchTemplate } from './templates/SearchTemplate.tsx';
import { CompareTemplate } from './templates/CompareTemplate.tsx';
import { ContributeTemplate } from './templates/ContributeTemplate.tsx';
import { AuthTemplate } from './templates/AuthTemplate.tsx';
import { AdminTemplate } from './templates/AdminTemplate.tsx';

export default function App() {
  // Navigation & UI state (sync directly with /dang-nhap and /dang-ky standalone auth routes)
  const initialRoute = useMemo(() => WebController.resolveRouteFromPath(window.location.pathname), []);
  const [activeSection, setActiveSection] = useState<ActiveSection>(initialRoute.section);
  const [authInitialMode, setAuthInitialMode] = useState<'login' | 'register'>(
    initialRoute.authMode
  );
  const pendingRegistrationRef = useRef<{ displayName?: string; favoriteFamily: InstrumentFamily } | null>(null);

  // Auth & RBAC state
  const [authReady, setAuthReady] = useState(false);
  const [firebaseUser, setFirebaseUser] = useState<FirebaseUser | null>(null);
  const [userProfile, setUserProfile] = useState<UserProfile | null>(null);
  const [authError, setAuthError] = useState<string | null>(null);
  const [authNotice, setAuthNotice] = useState<string | null>(null);

  const isSignedIn = Boolean(firebaseUser);
  const isGuest = Boolean(firebaseUser?.isAnonymous);
  const isRegisteredUser = Boolean(firebaseUser && !firebaseUser.isAnonymous);
  const isAdmin =
    isRegisteredUser &&
    UserModel.isAdminAccount({
      profile: userProfile,
      email: firebaseUser?.email,
      emailVerified: firebaseUser?.emailVerified,
      bootstrappedAdminEmail: BOOTSTRAPPED_ADMIN_EMAIL,
    });

  // Data collections
  const [samples, setSamples] = useState<SoundSample[]>(SEED_SAMPLES);
  const [comments, setComments] = useState<SampleComment[]>(SEED_COMMENTS);
  const [feedbackList, setFeedbackList] = useState<SearchFeedback[]>([]);
  const [usersList, setUsersList] = useState<UserProfile[]>([]);
  const [analytics, setAnalytics] = useState<AnalyticsSummary | null>(null);
  const [dataLoading, setDataLoading] = useState(true);
  const [heroImgFailed, setHeroImgFailed] = useState(false);
  const [failedFamilyImages, setFailedFamilyImages] = useState<Record<string, boolean>>({});

  // Browse filters & detail drawer
  const [searchTerm, setSearchTerm] = useState('');
  const [familyFilter, setFamilyFilter] = useState<InstrumentFamily | 'Tất cả'>('Tất cả');
  const [pitchFilter, setPitchFilter] = useState<string>('Tất cả');
  const [selectedDetailSampleId, setSelectedDetailSampleId] = useState<string | null>(null);

  // A/B comparison state (Slot A defaults to external file upload, Slot B defaults to library reference)
  const [sampleAId, setSampleAId] = useState<string>('guitar-c4-12');
  const [sampleBId, setSampleBId] = useState<string>('piano-a4-04');
  const [compareModeA, setCompareModeA] = useState<CompareSourceMode>('upload');
  const [compareModeB, setCompareModeB] = useState<CompareSourceMode>('library');
  const [externalCompareA, setExternalCompareA] = useState<ExternalCompareFile | null>(null);
  const [externalCompareB, setExternalCompareB] = useState<ExternalCompareFile | null>(null);
  const [compareSequenceState, setCompareSequenceState] = useState<
    'idle' | 'playing-a' | 'pause-gap' | 'playing-b'
  >('idle');
  const sequenceTimerRef = useRef<number | null>(null);
  const compareSequenceRef = useRef<'idle' | 'playing-a' | 'pause-gap' | 'playing-b'>('idle');
  compareSequenceRef.current = compareSequenceState;

  // HTML5 Audio playback state
  const audioRef = useRef<HTMLAudioElement | null>(null);
  const [activeSampleId, setActiveSampleId] = useState<string | null>(null);
  const [activeSampleTitle, setActiveSampleTitle] = useState<string>('');
  const [isPlaying, setIsPlaying] = useState(false);
  const [audioStatusText, setAudioStatusText] = useState<string>(
    'Sẵn sàng phát âm mẫu. Chọn nút "Phát: [Tên mẫu]" bằng chuột hoặc bàn phím (Tab + Enter/Space).'
  );
  const [audioErrorText, setAudioErrorText] = useState<string | null>(null);

  // Track server-side telemetry via AnalyticsService
  const fetchAnalyticsSummary = useCallback(async () => {
    const data = await AnalyticsService.fetchSummary();
    if (data) setAnalytics(data);
  }, []);

  const trackServerEvent = useCallback(
    async (eventType: 'visit' | 'play' | 'download' | 'ai_search', sample?: SoundSample) => {
      try {
        await AnalyticsService.trackEvent(eventType, sample?.family);
        if (firebaseUser) {
          const id = `evt_${Date.now()}_${Math.random().toString(36).slice(2, 7)}`;
          const dayKey = new Date().toISOString().slice(0, 10);
          await setDoc(doc(db, 'analytics_events', id), {
            id,
            eventType,
            sampleId: sample?.id || '',
            family: sample?.family || '',
            userId: firebaseUser.uid,
            dayKey,
            createdAt: serverTimestamp(),
          });
        }
      } catch {
        // Non-blocking telemetry
      }
    },
    [firebaseUser]
  );

  useEffect(() => {
    trackServerEvent('visit');
    fetchAnalyticsSummary();
  }, [fetchAnalyticsSummary, trackServerEvent]);

  // Ensure all curated seed samples exist in Firestore with zero initial counters (admin only)
  const ensureSeededInFirestore = useCallback(async (adminUser: FirebaseUser) => {
    try {
      const existingSnap = await getDocs(query(collection(db, 'samples'), limit(200)));
      const existingIds = new Set(existingSnap.docs.map((d) => d.id));
      const missingSamples = SEED_SAMPLES.filter((s) => !existingIds.has(s.id));

      const batch = writeBatch(db);
      let hasWrites = false;

      for (const s of missingSamples) {
        batch.set(doc(db, 'samples', s.id), {
          ...s,
          playCount: 0,
          downloadCount: 0,
          ratingSum: 0,
          ratingCount: 0,
          uploaderId: adminUser.uid,
          createdAt: serverTimestamp(),
          updatedAt: serverTimestamp(),
        });
        hasWrites = true;
      }

      // One-time cleanup of legacy fake seed counters & fake seed comments
      const cleanupDone = window.localStorage.getItem('amsac_stats_reset_v1') === '1';
      if (!cleanupDone) {
        for (const d of existingSnap.docs) {
          const data = d.data() as SoundSample;
          if (
            data.uploaderName === 'Ban biên tập Âm Sắc' &&
            (data.playCount > 0 || data.downloadCount > 0 || data.ratingCount > 0)
          ) {
            batch.update(d.ref, {
              playCount: 0,
              downloadCount: 0,
              ratingSum: 0,
              ratingCount: 0,
              updatedAt: serverTimestamp(),
            });
            hasWrites = true;
          }
        }
        const seedCommentIds = ['cmt-seed-1', 'cmt-seed-2', 'cmt-seed-3', 'cmt-seed-4'];
        for (const cid of seedCommentIds) {
          batch.delete(doc(db, 'comments', cid));
          hasWrites = true;
        }
      }

      if (hasWrites) {
        await batch.commit();
      }
      if (!cleanupDone) {
        window.localStorage.setItem('amsac_stats_reset_v1', '1');
      }
    } catch (err) {
      console.error('Seed Firestore check failed:', err);
    }
  }, []);

  // Load Firestore data based on auth role
  const loadCatalogData = useCallback(
    async (user: FirebaseUser | null, adminFlag: boolean) => {
      setDataLoading(true);
      try {
        let fetchedSamples: SoundSample[] = [];
        if (adminFlag) {
          const snap = await getDocs(
            query(collection(db, 'samples'), orderBy('createdAt', 'desc'), limit(120))
          );
          fetchedSamples = snap.docs.map((d) => d.data() as SoundSample);
        } else {
          const pubSnap = await getDocs(
            query(
              collection(db, 'samples'),
              where('status', '==', 'published'),
              limit(120)
            )
          );
          fetchedSamples = pubSnap.docs.map((d) => d.data() as SoundSample);

          if (user) {
            const ownSnap = await getDocs(
              query(
                collection(db, 'samples'),
                where('uploaderId', '==', user.uid),
                limit(40)
              )
            );
            const existingIds = new Set(fetchedSamples.map((s) => s.id));
            ownSnap.docs.forEach((d) => {
              const s = d.data() as SoundSample;
              if (!existingIds.has(s.id)) fetchedSamples.push(s);
            });
          }
        }

        if (fetchedSamples.length > 0) {
          // Ensure newly expanded multi-note seed variants are visible alongside DB records
          const existingIds = new Set(fetchedSamples.map((s) => s.id));
          const merged = [
            ...fetchedSamples,
            ...SEED_SAMPLES.filter((seed) => !existingIds.has(seed.id)),
          ];
          setSamples(merged);
        } else {
          setSamples(SEED_SAMPLES);
        }

        // Load approved comments (or all if admin) — never inject fake seed comments
        if (adminFlag) {
          const cSnap = await getDocs(
            query(collection(db, 'comments'), orderBy('createdAt', 'desc'), limit(200))
          );
          const list = cSnap.docs
            .map((d) => d.data() as SampleComment)
            .filter((c) => !c.id.startsWith('cmt-seed-'));
          setComments(list);

          const fbSnap = await getDocs(
            query(collection(db, 'feedback'), orderBy('createdAt', 'desc'), limit(50))
          );
          setFeedbackList(fbSnap.docs.map((d) => d.data() as SearchFeedback));

          const uSnap = await getDocs(query(collection(db, 'users'), limit(50)));
          setUsersList(uSnap.docs.map((d) => d.data() as UserProfile));
        } else {
          const cSnap = await getDocs(
            query(collection(db, 'comments'), where('status', '==', 'approved'), limit(200))
          );
          const list = cSnap.docs
            .map((d) => d.data() as SampleComment)
            .filter((c) => !c.id.startsWith('cmt-seed-'));
          setComments(list);
          setFeedbackList([]);
          setUsersList([]);
        }
      } catch (err) {
        console.error('Error loading Firestore catalog:', err);
        setSamples(SEED_SAMPLES);
        setComments([]);
      } finally {
        setDataLoading(false);
      }
    },
    []
  );

  // Firebase Auth listener
  useEffect(() => {
    const unsub = onAuthStateChanged(auth, async (user) => {
      setFirebaseUser(user);
      if (!user) {
        setUserProfile(null);
        setAuthReady(true);
        await loadCatalogData(null, false);
        return;
      }

      try {
        const isBootstrappedAdmin =
          user.email === BOOTSTRAPPED_ADMIN_EMAIL && user.emailVerified;

        const userRef = doc(db, 'users', user.uid);
        let profileSnap = await getDoc(userRef);
        let resolvedRole: 'user' | 'admin' = isBootstrappedAdmin ? 'admin' : 'user';

        if (!profileSnap.exists()) {
          const pendingReg = pendingRegistrationRef.current;
          const resolvedDisplayName =
            pendingReg?.displayName ||
            user.displayName ||
            (user.isAnonymous ? 'Khách trải nghiệm' : user.email?.split('@')[0]) ||
            'Thành viên';
          pendingRegistrationRef.current = null;
          const newProfile = {
            uid: user.uid,
            displayName: resolvedDisplayName,
            photoURL: user.photoURL || '',
            role: resolvedRole,
            createdAt: serverTimestamp(),
            updatedAt: serverTimestamp(),
          };
          await setDoc(userRef, newProfile);
          if (isBootstrappedAdmin) {
            await setDoc(doc(db, 'admins', user.uid), {
              uid: user.uid,
              grantedAt: serverTimestamp(),
            });
          }
          setUserProfile({
            uid: user.uid,
            displayName: newProfile.displayName,
            photoURL: newProfile.photoURL,
            role: resolvedRole,
          });
        } else {
          const data = profileSnap.data() as UserProfile;
          const pendingReg = pendingRegistrationRef.current;
          pendingRegistrationRef.current = null;
          if (pendingReg?.displayName && pendingReg.displayName !== data.displayName) {
            await updateDoc(userRef, {
              displayName: pendingReg.displayName,
              updatedAt: serverTimestamp(),
            });
            data.displayName = pendingReg.displayName;
          }
          resolvedRole = isBootstrappedAdmin ? 'admin' : data.role;
          setUserProfile({ ...data, role: resolvedRole });
        }

        const adminFlag = resolvedRole === 'admin';
        if (adminFlag) {
          await ensureSeededInFirestore(user);
        }
        setAuthReady(true);
        setActiveSection((prev) => {
          if (prev === 'auth') {
            if (window.location.pathname === '/dang-nhap' || window.location.pathname === '/dang-ky') {
              window.history.replaceState({}, '', '/');
            }
            return 'home';
          }
          return prev;
        });
        await loadCatalogData(user, adminFlag);
      } catch (err) {
        console.error('Auth profile sync error:', err);
        setAuthReady(true);
        await loadCatalogData(user, false);
      }
    });

    return () => unsub();
  }, [ensureSeededInFirestore, loadCatalogData]);

  // Support browser back/forward navigation for standalone /dang-nhap and /dang-ky routes
  useEffect(() => {
    const handlePopState = () => {
      const route = WebController.resolveRouteFromPath(window.location.pathname);
      if (route.section === 'auth') {
        setAuthInitialMode(route.authMode);
        setActiveSection('auth');
      } else {
        setActiveSection((prev) => (prev === 'auth' ? 'home' : prev));
      }
    };
    window.addEventListener('popstate', handlePopState);
    return () => window.removeEventListener('popstate', handlePopState);
  }, []);

  // Guard: strictly prevent non-admins from staying on admin page
  useEffect(() => {
    if (authReady && activeSection === 'admin' && !isAdmin) {
      setActiveSection('home');
    }
  }, [activeSection, authReady, isAdmin]);

  const navigateToSection = useCallback((section: ActiveSection) => {
    if (section !== 'auth') {
      if (window.location.pathname === '/dang-nhap' || window.location.pathname === '/dang-ky') {
        window.history.pushState({}, '', '/');
      }
    }
    setActiveSection(section);
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }, []);

  const openAuthPage = useCallback((mode: 'login' | 'register' = 'login') => {
    setAuthError(null);
    setAuthNotice(null);
    setAuthInitialMode(mode);
    setActiveSection('auth');
    const targetPath = WebController.getAuthPath(mode);
    if (window.location.pathname !== targetPath) {
      window.history.pushState({}, '', targetPath);
    }
    window.scrollTo({ top: 0, behavior: 'auto' });
  }, []);

  const handleAuthModeChange = useCallback((mode: 'login' | 'register') => {
    setAuthInitialMode(mode);
    const targetPath = WebController.getAuthPath(mode);
    if (window.location.pathname !== targetPath) {
      window.history.replaceState({}, '', targetPath);
    }
  }, []);

  const handleEmailLogin = async (credentials: { email: string; password: string }) => {
    setAuthError(null);
    setAuthNotice(null);
    try {
      await AuthController.loginWithEmail(credentials.email, credentials.password);
    } catch (err) {
      setAuthError(err instanceof Error ? err.message : 'Đăng nhập chưa hoàn tất.');
    }
  };

  const handleEmailRegister = async (details: {
    displayName: string;
    email: string;
    password: string;
    favoriteFamily: InstrumentFamily;
  }) => {
    setAuthError(null);
    setAuthNotice(null);
    pendingRegistrationRef.current = {
      displayName: details.displayName,
      favoriteFamily: details.favoriteFamily,
    };
    setFamilyFilter(details.favoriteFamily);
    try {
      await AuthController.registerWithEmail(details);
    } catch (err) {
      pendingRegistrationRef.current = null;
      setAuthError(err instanceof Error ? err.message : 'Đăng ký chưa hoàn tất.');
    }
  };

  const handleResetPassword = async (email: string): Promise<boolean> => {
    setAuthError(null);
    setAuthNotice(null);
    try {
      await AuthController.sendPasswordReset(email);
      return true;
    } catch (err) {
      setAuthError(err instanceof Error ? err.message : 'Không thể gửi email đặt lại mật khẩu.');
      return false;
    }
  };

  const handleGoogleAuth = async (registrationDetails?: {
    displayName?: string;
    favoriteFamily: InstrumentFamily;
  }) => {
    setAuthError(null);
    setAuthNotice(null);
    if (registrationDetails) {
      pendingRegistrationRef.current = registrationDetails;
      setFamilyFilter(registrationDetails.favoriteFamily);
    }
    try {
      await AuthController.signInWithGoogle();
    } catch (err) {
      pendingRegistrationRef.current = null;
      setAuthError(err instanceof Error ? err.message : 'Đăng nhập Google chưa hoàn tất.');
    }
  };

  const handleGithubAuth = async (registrationDetails?: {
    displayName?: string;
    favoriteFamily: InstrumentFamily;
  }) => {
    setAuthError(null);
    setAuthNotice(null);
    if (registrationDetails) {
      pendingRegistrationRef.current = registrationDetails;
      setFamilyFilter(registrationDetails.favoriteFamily);
    }
    try {
      await AuthController.signInWithGithub();
    } catch (err) {
      pendingRegistrationRef.current = null;
      setAuthError(err instanceof Error ? err.message : 'Đăng nhập GitHub chưa hoàn tất.');
    }
  };

  const handleAnonymousAuth = async () => {
    setAuthError(null);
    setAuthNotice(null);
    try {
      await AuthController.signInAsGuest();
    } catch (err) {
      setAuthError(err instanceof Error ? err.message : 'Không thể vào bằng tài khoản Khách.');
    }
  };

  const handleSignOut = async () => {
    await AuthController.logout();
    if (
      activeSection === 'admin' ||
      activeSection === 'ai-search' ||
      activeSection === 'compare' ||
      activeSection === 'contribute'
    ) {
      navigateToSection('home');
    }
  };

  // Audio playback controls with explicit text state & audio.onerror
  const stopPlayback = useCallback(() => {
    if (sequenceTimerRef.current) {
      window.clearTimeout(sequenceTimerRef.current);
      sequenceTimerRef.current = null;
    }
    setCompareSequenceState('idle');
    if (audioRef.current) {
      audioRef.current.pause();
      audioRef.current.currentTime = 0;
    }
    setIsPlaying(false);
    setActiveSampleId(null);
    setAudioStatusText('Đã dừng phát âm thanh.');
  }, []);

  const playSample = useCallback(
    async (sample: SoundSample, isPartOfSequence = false) => {
      if (!isPartOfSequence) {
        if (sequenceTimerRef.current) {
          window.clearTimeout(sequenceTimerRef.current);
          sequenceTimerRef.current = null;
        }
        setCompareSequenceState('idle');
      }

      setAudioErrorText(null);
      setActiveSampleId(sample.id);
      setActiveSampleTitle(sample.title);
      setAudioStatusText(
        `Đang tải và phát: ${sample.title} (${sample.instrumentName} · ${sample.pitch})`
      );

      if (audioRef.current) {
        audioRef.current.src = sample.audioUrl;
        try {
          await audioRef.current.play();
          setIsPlaying(true);
          const isLocalCompare = sample.id.startsWith('ext-compare-');
          setAudioStatusText(
            isLocalCompare
              ? `Đang phát tệp ngoài: ${sample.title}`
              : `Đang phát: ${sample.title} (${sample.instrumentName} · Cao độ ${sample.pitch})`
          );

          if (!isLocalCompare) {
            trackServerEvent('play', sample);

            // Increment playCount in Firestore if sample exists in DB and user is signed in
            if (firebaseUser && sample.status === 'published') {
              updateDoc(doc(db, 'samples', sample.id), {
                playCount: increment(1),
                updatedAt: serverTimestamp(),
              }).catch(() => {
                // Silent fallback if sample is local seed only
              });
            }
            setSamples((prev) =>
              prev.map((s) => (s.id === sample.id ? { ...s, playCount: s.playCount + 1 } : s))
            );
          }
        } catch {
          // audio.onerror handles actual load failures
        }
      }
    },
    [firebaseUser, trackServerEvent]
  );

  const resolveCompareSample = useCallback(
    (slot: 'A' | 'B'): SoundSample | null => {
      if (slot === 'A') {
        if (compareModeA === 'upload') return externalCompareA?.sample ?? null;
        return samples.find((s) => s.id === sampleAId) ?? samples[0] ?? null;
      }
      if (compareModeB === 'upload') return externalCompareB?.sample ?? null;
      return samples.find((s) => s.id === sampleBId) ?? samples[1] ?? samples[0] ?? null;
    },
    [compareModeA, compareModeB, externalCompareA, externalCompareB, sampleAId, sampleBId, samples]
  );

  const playSequentialAB = useCallback(() => {
    const sampleA = resolveCompareSample('A');
    const sampleB = resolveCompareSample('B');
    if (!sampleA || !sampleB) return;

    setCompareSequenceState('playing-a');
    playSample(sampleA, true);
  }, [playSample, resolveCompareSample]);

  const handleAudioEnded = useCallback(() => {
    if (compareSequenceRef.current === 'playing-a') {
      setCompareSequenceState('pause-gap');
      setIsPlaying(false);
      setAudioStatusText('Đang chuyển sang Mẫu B...');
      sequenceTimerRef.current = window.setTimeout(() => {
        const sampleB = resolveCompareSample('B');
        if (sampleB) {
          setCompareSequenceState('playing-b');
          playSample(sampleB, true);
        } else {
          setCompareSequenceState('idle');
        }
      }, 350);
    } else if (compareSequenceRef.current === 'playing-b') {
      setCompareSequenceState('idle');
      setIsPlaying(false);
      setActiveSampleId(null);
      setAudioStatusText('Đã hoàn tất phát nối tiếp Mẫu A và Mẫu B.');
    } else {
      setIsPlaying(false);
      setActiveSampleId(null);
      setAudioStatusText(`Đã phát xong: ${activeSampleTitle}`);
    }
  }, [activeSampleTitle, playSample, resolveCompareSample]);

  const handleAudioError = useCallback(() => {
    setIsPlaying(false);
    setCompareSequenceState('idle');
    const name = activeSampleTitle || 'âm mẫu';
    setAudioErrorText(
      `Lỗi phát âm thanh (audio.onerror): Không thể tải hoặc giải mã tệp âm thanh cho "${name}". Tệp có thể bị thiếu hoặc đường dẫn không hợp lệ.`
    );
    setAudioStatusText(`Lỗi phát tệp: ${name}`);
    setActiveSampleId(null);
  }, [activeSampleTitle]);

  const triggerBrokenAudioCheck = () => {
    const brokenSample: SoundSample = {
      id: 'broken-test-sample',
      title: 'Mẫu kiểm tra lỗi #00',
      instrumentName: 'Tệp lỗi mô phỏng',
      family: 'Dây',
      pitch: 'C4',
      frequencyHz: 261.63,
      durationSec: 1.5,
      audioUrl: '/api/audio/broken-test-sample',
      source: 'Kiểm thử xử lý audio.onerror',
      license: 'Test',
      status: 'published',
      uploaderId: 'system',
      uploaderName: 'Hệ thống',
      playCount: 0,
      downloadCount: 0,
      ratingSum: 0,
      ratingCount: 0,
      indexed: false,
    };
    playSample(brokenSample);
  };

  const handleDownloadSample = async (sample: SoundSample) => {
    trackServerEvent('download', sample);
    if (firebaseUser && sample.status === 'published') {
      updateDoc(doc(db, 'samples', sample.id), {
        downloadCount: increment(1),
        updatedAt: serverTimestamp(),
      }).catch(() => {});
    }
    setSamples((prev) =>
      prev.map((s) => (s.id === sample.id ? { ...s, downloadCount: s.downloadCount + 1 } : s))
    );

    const dlUrl = AudioStorageService.buildDownloadUrl(sample.audioUrl);
    const link = document.createElement('a');
    link.href = dlUrl;
    link.download = `${sample.id}.wav`;
    document.body.appendChild(link);
    link.click();
    link.remove();
    fetchAnalyticsSummary();
  };

  // Firestore mutation handlers
  const handleCreateSample = async (payload: {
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
  }) => {
    if (!firebaseUser || !isRegisteredUser) return;
    const id = `smp_${Date.now()}_${Math.random().toString(36).slice(2, 7)}`;
    const targetStatus: SampleStatus = isAdmin ? payload.status || 'published' : 'pending';
    const newDoc = {
      id,
      title: payload.title,
      instrumentName: payload.instrumentName,
      family: payload.family,
      pitch: payload.pitch,
      frequencyHz: payload.frequencyHz,
      durationSec: payload.durationSec,
      audioUrl: payload.audioUrl,
      source: payload.source,
      license: payload.license,
      status: targetStatus,
      uploaderId: firebaseUser.uid,
      uploaderName: userProfile?.displayName || firebaseUser.displayName || 'Thành viên',
      playCount: 0,
      downloadCount: 0,
      ratingSum: 0,
      ratingCount: 0,
      indexed: targetStatus === 'published',
      createdAt: serverTimestamp(),
      updatedAt: serverTimestamp(),
    };

    try {
      await setDoc(doc(db, 'samples', id), newDoc);
      await loadCatalogData(firebaseUser, isAdmin);
    } catch (err) {
      handleFirestoreError(err, OperationType.CREATE, `samples/${id}`);
    }
  };

  const handleUpdateSample = async (
    sampleId: string,
    updates: Partial<
      Pick<
        SoundSample,
        'title' | 'instrumentName' | 'family' | 'pitch' | 'source' | 'license' | 'status' | 'indexed'
      >
    >
  ) => {
    try {
      await updateDoc(doc(db, 'samples', sampleId), {
        ...updates,
        updatedAt: serverTimestamp(),
      });
      await loadCatalogData(firebaseUser, isAdmin);
    } catch (err) {
      handleFirestoreError(err, OperationType.UPDATE, `samples/${sampleId}`);
    }
  };

  const handleDeleteSample = async (sampleId: string) => {
    try {
      await deleteDoc(doc(db, 'samples', sampleId));
      setSamples((prev) => prev.filter((s) => s.id !== sampleId));
    } catch (err) {
      handleFirestoreError(err, OperationType.DELETE, `samples/${sampleId}`);
    }
  };

  const handleRebuildIndex = async () => {
    if (!isAdmin) return;
    try {
      const batch = writeBatch(db);
      samples.forEach((s) => {
        batch.update(doc(db, 'samples', s.id), {
          indexed: s.status === 'published',
          updatedAt: serverTimestamp(),
        });
      });
      await batch.commit();
      await loadCatalogData(firebaseUser, isAdmin);
    } catch (err) {
      handleFirestoreError(err, OperationType.WRITE, 'samples');
    }
  };

  const handleSubmitComment = async (payload: {
    sampleId: string;
    rating: number;
    qualityTag: QualityTag;
    content: string;
  }) => {
    if (!firebaseUser || !isRegisteredUser) return;
    const commentId = `cmt_${Date.now()}_${Math.random().toString(36).slice(2, 7)}`;
    const authorName = userProfile?.displayName || firebaseUser.displayName || 'Thành viên';

    try {
      // 1. Always persist the real comment & rating directly to Firestore comments collection
      await setDoc(doc(db, 'comments', commentId), {
        id: commentId,
        sampleId: payload.sampleId,
        authorId: firebaseUser.uid,
        authorName,
        rating: payload.rating,
        qualityTag: payload.qualityTag,
        content: payload.content,
        status: 'approved',
        createdAt: serverTimestamp(),
        updatedAt: serverTimestamp(),
      });

      // 2. Immediately update local state so user sees the review & real average right away
      const localComment: SampleComment = {
        id: commentId,
        sampleId: payload.sampleId,
        authorId: firebaseUser.uid,
        authorName,
        rating: payload.rating,
        qualityTag: payload.qualityTag,
        content: payload.content,
        status: 'approved',
      };
      setComments((prev) => [localComment, ...prev]);

      // 3. Best-effort sync of rating aggregates on the sample doc if it exists in Firestore
      try {
        const sampleRef = doc(db, 'samples', payload.sampleId);
        const sampleSnap = await getDoc(sampleRef);
        if (sampleSnap.exists()) {
          await updateDoc(sampleRef, {
            ratingSum: increment(payload.rating),
            ratingCount: increment(1),
            updatedAt: serverTimestamp(),
          });
        }
      } catch {
        // Non-blocking: UI computes real ratings dynamically from comments collection
      }

      setSamples((prev) =>
        prev.map((s) =>
          s.id === payload.sampleId
            ? {
                ...s,
                ratingSum: s.ratingSum + payload.rating,
                ratingCount: s.ratingCount + 1,
              }
            : s
        )
      );
    } catch (err) {
      handleFirestoreError(err, OperationType.CREATE, `comments/${commentId}`);
    }
  };

  const handleFlagComment = async (commentId: string) => {
    try {
      await updateDoc(doc(db, 'comments', commentId), {
        status: 'flagged',
        updatedAt: serverTimestamp(),
      });
      await loadCatalogData(firebaseUser, isAdmin);
    } catch (err) {
      handleFirestoreError(err, OperationType.UPDATE, `comments/${commentId}`);
    }
  };

  const handleUpdateCommentStatus = async (commentId: string, status: 'approved' | 'hidden') => {
    try {
      await updateDoc(doc(db, 'comments', commentId), {
        status,
        updatedAt: serverTimestamp(),
      });
      await loadCatalogData(firebaseUser, isAdmin);
    } catch (err) {
      handleFirestoreError(err, OperationType.UPDATE, `comments/${commentId}`);
    }
  };

  const handleDeleteComment = async (commentId: string) => {
    try {
      await deleteDoc(doc(db, 'comments', commentId));
      setComments((prev) => prev.filter((c) => c.id !== commentId));
    } catch (err) {
      handleFirestoreError(err, OperationType.DELETE, `comments/${commentId}`);
    }
  };

  const handleSubmitFeedback = async (payload: {
    queryId: string;
    sampleId: string;
    sampleTitle: string;
    predictedFamily: string;
    reason: string;
  }) => {
    if (!firebaseUser || !isRegisteredUser) return;
    const fbId = `fb_${Date.now()}_${Math.random().toString(36).slice(2, 7)}`;
    try {
      await setDoc(doc(db, 'feedback', fbId), {
        id: fbId,
        queryId: payload.queryId,
        sampleId: payload.sampleId,
        sampleTitle: payload.sampleTitle,
        predictedFamily: payload.predictedFamily,
        reason: payload.reason,
        reporterId: firebaseUser.uid,
        reporterName: userProfile?.displayName || firebaseUser.displayName || 'Thành viên',
        status: 'open',
        createdAt: serverTimestamp(),
        updatedAt: serverTimestamp(),
      });
      if (isAdmin) await loadCatalogData(firebaseUser, isAdmin);
    } catch (err) {
      handleFirestoreError(err, OperationType.CREATE, `feedback/${fbId}`);
    }
  };

  const handleResolveFeedback = async (feedbackId: string, status: 'resolved' | 'dismissed') => {
    try {
      await updateDoc(doc(db, 'feedback', feedbackId), {
        status,
        updatedAt: serverTimestamp(),
      });
      await loadCatalogData(firebaseUser, isAdmin);
    } catch (err) {
      handleFirestoreError(err, OperationType.UPDATE, `feedback/${feedbackId}`);
    }
  };

  const handleUpdateUserRole = async (uid: string, role: 'user' | 'admin') => {
    try {
      const batch = writeBatch(db);
      batch.update(doc(db, 'users', uid), {
        role,
        updatedAt: serverTimestamp(),
      });
      if (role === 'admin') {
        batch.set(doc(db, 'admins', uid), {
          uid,
          grantedAt: serverTimestamp(),
        });
      } else {
        batch.delete(doc(db, 'admins', uid));
      }
      await batch.commit();
      await loadCatalogData(firebaseUser, isAdmin);
    } catch (err) {
      handleFirestoreError(err, OperationType.UPDATE, `users/${uid}`);
    }
  };

  // Derived view models via WebController (MVC)
  const publishedSamples = useMemo(
    () => samples.filter((s) => s.status === 'published'),
    [samples]
  );

  const libraryViewModel = useMemo(
    () =>
      WebController.buildLibraryViewModel(samples, {
        searchTerm,
        familyFilter,
        pitchFilter,
      }),
    [familyFilter, pitchFilter, samples, searchTerm]
  );

  const userContributedSamples = useMemo(() => {
    if (!firebaseUser) return [];
    return samples.filter((s) => s.uploaderId === firebaseUser.uid);
  }, [firebaseUser, samples]);

  const selectedDetailSample = useMemo(
    () => samples.find((s) => s.id === selectedDetailSampleId) || null,
    [samples, selectedDetailSampleId]
  );

  const navItems = useMemo(
    () => WebController.getNavigationItems(isAdmin, isRegisteredUser),
    [isAdmin, isRegisteredUser]
  );

  // Render Login / Registration as a completely standalone full-screen page via AuthTemplate
  if (activeSection === 'auth') {
    return (
      <AuthTemplate
        initialMode={authInitialMode}
        authError={authError}
        authNotice={authNotice}
        onClearError={() => setAuthError(null)}
        onClearNotice={() => setAuthNotice(null)}
        onModeChange={handleAuthModeChange}
        onEmailLogin={handleEmailLogin}
        onEmailRegister={handleEmailRegister}
        onResetPassword={handleResetPassword}
        onGoogleAuth={handleGoogleAuth}
        onGithubAuth={handleGithubAuth}
        onAnonymousAuth={handleAnonymousAuth}
        onBackHome={() => navigateToSection('home')}
      />
    );
  }

  return (
    <>
      {/* Hidden native audio element with real onEnded and onError handlers */}
      <audio
        ref={audioRef}
        onEnded={handleAudioEnded}
        onError={handleAudioError}
        preload="none"
      />

      <LayoutTemplate
        activeSection={activeSection}
        navItems={navItems}
        authReady={authReady}
        isSignedIn={isSignedIn}
        isGuest={isGuest}
        isAdmin={isAdmin}
        displayName={
          userProfile?.displayName ||
          firebaseUser?.displayName ||
          (firebaseUser?.isAnonymous ? 'Khách' : 'Thành viên')
        }
        authError={authError}
        audioErrorText={audioErrorText}
        audioStatusText={audioStatusText}
        isPlaying={isPlaying}
        onNavigate={navigateToSection}
        onOpenAuth={() => openAuthPage('login')}
        onSignOut={handleSignOut}
        onClearAuthError={() => setAuthError(null)}
        onStopPlayback={stopPlayback}
        onTriggerBrokenAudioCheck={triggerBrokenAudioCheck}
      >

        {/* PAGE 1: HOME */}
        {activeSection === 'home' && (
          <HomeTemplate
            publishedSamples={publishedSamples}
            isSignedIn={isRegisteredUser}
            heroImgFailed={heroImgFailed}
            failedFamilyImages={failedFamilyImages}
            onHeroImgError={() => setHeroImgFailed(true)}
            onFamilyImgError={(fam) =>
              setFailedFamilyImages((prev) => ({ ...prev, [fam]: true }))
            }
            onNavigate={navigateToSection}
            onSelectFamily={setFamilyFilter}
            onOpenRegister={() => openAuthPage('register')}
          />
        )}

        {/* PAGE 2: SOUND SAMPLE LIBRARY (Grouped instrument frames with note selectors) */}
        {activeSection === 'library' && (
          <BrowseLibraryTemplate
            instrumentGroups={libraryViewModel.instrumentGroups}
            totalFilteredNotes={libraryViewModel.filteredSamples.length}
            comments={comments}
            dataLoading={dataLoading}
            searchTerm={searchTerm}
            familyFilter={familyFilter}
            pitchFilter={pitchFilter}
            availablePitches={libraryViewModel.availablePitches}
            activeSampleId={activeSampleId}
            isPlaying={isPlaying}
            sampleAId={sampleAId}
            sampleBId={sampleBId}
            canCompare={isRegisteredUser}
            failedFamilyImages={failedFamilyImages}
            onImageError={(fam) => setFailedFamilyImages((prev) => ({ ...prev, [fam]: true }))}
            onSearchTermChange={setSearchTerm}
            onFamilyFilterChange={setFamilyFilter}
            onPitchFilterChange={setPitchFilter}
            onResetFilters={() => {
              setSearchTerm('');
              setFamilyFilter('Tất cả');
              setPitchFilter('Tất cả');
            }}
            onPlaySample={(s) => playSample(s)}
            onStopPlayback={stopPlayback}
            onSelectA={(id) => {
              if (!isRegisteredUser) {
                openAuthPage('login');
                return;
              }
              setCompareModeA('library');
              setSampleAId(id);
              setActiveSection('compare');
            }}
            onSelectB={(id) => {
              if (!isRegisteredUser) {
                openAuthPage('login');
                return;
              }
              setCompareModeB('library');
              setSampleBId(id);
              setActiveSection('compare');
            }}
            onOpenDetail={(id) => setSelectedDetailSampleId(id)}
            onDownloadSample={handleDownloadSample}
          />
        )}

        {/* LOCKED GATE FOR GUEST / UNAUTHENTICATED USERS */}
        {!isRegisteredUser &&
          (activeSection === 'ai-search' ||
            activeSection === 'compare' ||
            activeSection === 'contribute') && (
            <section className="bg-white border border-slate-200 rounded-xl p-8 sm:p-10 text-center max-w-2xl mx-auto space-y-5">
              <div className="w-12 h-12 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 flex items-center justify-center mx-auto">
                <Lock className="w-6 h-6" />
              </div>
              <div className="space-y-2">
                <h2 className="text-xl font-bold text-slate-900">
                  {activeSection === 'ai-search'
                    ? 'Nhận diện giai điệu AI dành cho thành viên đã đăng nhập'
                    : activeSection === 'compare'
                      ? 'So sánh âm sắc A/B dành cho thành viên đã đăng nhập'
                      : 'Đóng góp âm mẫu dành cho thành viên đã đăng nhập'}
                </h2>
                <p className="text-sm text-slate-600 leading-relaxed">
                  {isGuest
                    ? 'Bạn đang truy cập bằng tài khoản Khách nên chỉ có quyền xem và nghe kho âm thanh. Vui lòng đăng nhập hoặc đăng ký tài khoản (Email, Google hoặc GitHub) để mở khóa tính năng này.'
                    : 'Tài khoản Khách chỉ có quyền xem và nghe kho âm thanh. Vui lòng đăng nhập hoặc đăng ký tài khoản (Email, Google hoặc GitHub) để sử dụng Nhận diện AI, So sánh A/B, Đánh giá và Đóng góp.'}
                </p>
              </div>
              <div className="flex flex-wrap items-center justify-center gap-3 pt-1">
                <button
                  type="button"
                  onClick={() => openAuthPage('login')}
                  className="px-5 py-2.5 text-sm font-semibold bg-slate-900 text-white rounded-lg hover:bg-slate-800 transition-colors"
                >
                  Đăng nhập tài khoản
                </button>
                <button
                  type="button"
                  onClick={() => openAuthPage('register')}
                  className="px-5 py-2.5 text-sm font-semibold bg-amber-700 text-white rounded-lg hover:bg-amber-800 transition-colors"
                >
                  Đăng ký mới
                </button>
                <button
                  type="button"
                  onClick={() => navigateToSection('library')}
                  className="px-5 py-2.5 text-sm font-medium bg-white border border-slate-300 text-slate-800 rounded-lg hover:bg-slate-50 transition-colors"
                >
                  Mở Kho âm thanh
                </button>
              </div>
            </section>
          )}

        {/* PAGE 3: AI MELODY & SAMPLE SEARCH (Registered users & Admin only) */}
        {activeSection === 'ai-search' && isRegisteredUser && (
          <SearchTemplate
            samples={samples}
            activeSampleId={activeSampleId}
            isPlaying={isPlaying}
            onPlaySample={(s) => playSample(s)}
            onStopPlayback={stopPlayback}
            onSwitchToBrowse={(fam) => {
              if (fam) setFamilyFilter(fam);
              setActiveSection('library');
            }}
            onSubmitFeedback={handleSubmitFeedback}
            onTrackAiSearch={() => {
              trackServerEvent('ai_search');
              fetchAnalyticsSummary();
            }}
            isSignedIn={isRegisteredUser}
            onRequestSignIn={() => openAuthPage('login')}
          />
        )}

        {/* PAGE 4: A/B COMPARE STUDIO (Registered users & Admin only) */}
        {activeSection === 'compare' && isRegisteredUser && (
          <CompareTemplate
            samples={publishedSamples}
            sampleAId={sampleAId}
            sampleBId={sampleBId}
            modeA={compareModeA}
            modeB={compareModeB}
            externalA={externalCompareA}
            externalB={externalCompareB}
            onModeAChange={setCompareModeA}
            onModeBChange={setCompareModeB}
            onSelectA={setSampleAId}
            onSelectB={setSampleBId}
            onUploadExternalA={setExternalCompareA}
            onUploadExternalB={setExternalCompareB}
            activeSampleId={activeSampleId}
            isPlaying={isPlaying}
            compareSequenceState={compareSequenceState}
            onPlaySample={(s) => playSample(s)}
            onStopPlayback={stopPlayback}
            onPlaySequentialAB={playSequentialAB}
          />
        )}

        {/* PAGE 5: USER CONTRIBUTE (Registered users & Admin only) */}
        {activeSection === 'contribute' && isRegisteredUser && (
          <ContributeTemplate
            isSignedIn={isRegisteredUser}
            isAdmin={isAdmin}
            userSamples={userContributedSamples}
            onRequestSignIn={() => openAuthPage('login')}
            onCreateSample={handleCreateSample}
          />
        )}


        {/* PAGE 7: ADMIN CONSOLE (ONLY RENDERED WHEN isAdmin === true) */}
        {activeSection === 'admin' && isAdmin && (
          <AdminTemplate
            isAdmin={isAdmin}
            isSignedIn={isSignedIn}
            samples={samples}
            comments={comments}
            feedbackList={feedbackList}
            usersList={usersList}
            analytics={analytics}
            activeSampleId={activeSampleId}
            isPlaying={isPlaying}
            onRequestSignIn={() => openAuthPage('login')}
            onPlaySample={(s) => playSample(s)}
            onStopPlayback={stopPlayback}
            onAddAdminSample={handleCreateSample}
            onUpdateSample={handleUpdateSample}
            onDeleteSample={handleDeleteSample}
            onRebuildIndex={handleRebuildIndex}
            onUpdateCommentStatus={handleUpdateCommentStatus}
            onDeleteComment={handleDeleteComment}
            onResolveFeedback={handleResolveFeedback}
            onUpdateUserRole={handleUpdateUserRole}
            onRefreshAnalytics={fetchAnalyticsSummary}
          />
        )}
      </LayoutTemplate>

      {/* Sample Detail, Quality Rating & Comments Drawer */}
      <SampleDetailDrawer
        sample={selectedDetailSample}
        comments={comments}
        activeSampleId={activeSampleId}
        isPlaying={isPlaying}
        isSignedIn={isRegisteredUser}
        onClose={() => setSelectedDetailSampleId(null)}
        onPlaySample={(s) => playSample(s)}
        onStopPlayback={stopPlayback}
        onDownloadSample={handleDownloadSample}
        onSubmitComment={handleSubmitComment}
        onFlagComment={handleFlagComment}
        onRequestSignIn={() => {
          setSelectedDetailSampleId(null);
          openAuthPage('login');
        }}
      />
    </>
  );
}
