import { useEffect, useRef, useState, type FormEvent } from 'react';
import {
  AlertCircle,
  ArrowRight,
  Check,
  ChevronDown,
  ChevronUp,
  Eye,
  EyeOff,
  History,
  KeyRound,
  Lock,
  Mail,
  Minus,
  QrCode,
  Shield,
  ShieldCheck,
  Sparkles,
  User as UserIcon,
  UserCog,
  UserPlus,
} from 'lucide-react';
import firebaseConfig from '../../firebase-applet-config.json';
import {
  registerWithEmail,
  sendAccountPasswordResetEmail,
  signInWithEmail,
  signInWithGoogle,
} from '../lib/firebase';
import { ROLE_METADATA, USER_ROLES } from '../types/inventory';
import { BrandLogo } from './BrandLogo';
import { PWAInstallButton } from './PWAInstallButton';
import { useNotification } from './NotificationProvider';
import {
  handleTitleCaseCompositionEnd,
  handleTitleCaseInput,
  toTitleCase,
} from '../utils/textCase';

type EmailAuthMode = 'login' | 'register' | 'reset';

interface MappedAuthError {
  title: string;
  message: string;
  actionKind?:
    | 'firebase_providers'
    | 'firebase_authorized_domains'
    | 'google_oauth_consent'
    | 'switch_to_register'
    | 'switch_to_login';
}

const FIREBASE_AUTH_PROVIDERS_URL = `https://console.firebase.google.com/project/${firebaseConfig.projectId}/authentication/providers`;
const FIREBASE_AUTH_SETTINGS_URL = `https://console.firebase.google.com/project/${firebaseConfig.projectId}/authentication/settings`;
const GOOGLE_OAUTH_CONSENT_URL = `https://console.cloud.google.com/apis/credentials/consent?project=${firebaseConfig.projectId}`;

function mapFirebaseAuthError(err: unknown, mode: EmailAuthMode | 'google'): MappedAuthError {
  const raw = err instanceof Error ? err.message : String(err);
  const lower = raw.toLowerCase();

  if (raw.includes('auth/api-key-not-valid') || raw.includes('api-key-not-valid')) {
    return {
      title: 'API Key Firebase Tidak Valid',
      actionKind: 'firebase_providers',
      message:
        'Kunci API (API Key) Firebase di file konfigurasi tidak valid. Periksa file firebase-applet-config.json atau pastikan API Key project Firebase aktif.',
    };
  }
  if (raw.includes('auth/unauthorized-domain')) {
    const currentHost = typeof window !== 'undefined' ? window.location.hostname : '';
    const hostInfo = currentHost ? ` (${currentHost})` : '';
    return {
      title: 'Domain Belum Diizinkan (Unauthorized Domain)',
      actionKind: 'firebase_authorized_domains',
      message:
        `Domain${hostInfo} belum terdaftar di daftar Authorized domains Firebase Authentication. Buka Firebase Console → Authentication → Settings → Authorized domains untuk menambahkannya, atau masuk menggunakan Email & Kata Sandi di bawah.`,
    };
  }
  if (raw.includes('auth/operation-not-allowed')) {
    return {
      title: 'Metode Email/Password Belum Aktif',
      actionKind: 'firebase_providers',
      message:
        'Penyedia Email/Password belum diaktifkan di Firebase Console project ini. Admin perlu mengaktifkan Email/Password pada Authentication → Sign-in method, atau pengguna dapat masuk melalui Akun Google.',
    };
  }
  if (raw.includes('auth/email-already-in-use')) {
    return {
      title: 'Email Sudah Terdaftar',
      actionKind: 'switch_to_login',
      message:
        'Alamat email ini sudah terdaftar di sistem autentikasi (meskipun database inventaris telah diformat). Silakan masuk melalui tab "Masuk", atau gunakan "Lupa Sandi".',
    };
  }
  if (raw.includes('auth/weak-password')) {
    return {
      title: 'Kata Sandi Terlalu Lemah',
      message: 'Gunakan kata sandi minimal 6 karakter dengan kombinasi huruf dan angka.',
    };
  }
  if (
    raw.includes('auth/invalid-credential') ||
    raw.includes('auth/wrong-password') ||
    raw.includes('auth/user-not-found')
  ) {
    return {
      title: 'Kredensial Tidak Cocok',
      message: 'Email atau kata sandi tidak sesuai. Periksa kembali atau gunakan "Lupa Sandi".',
    };
  }
  if (raw.includes('auth/invalid-email')) {
    return {
      title: 'Format Email Tidak Valid',
      message: 'Pastikan alamat email ditulis dengan format yang benar.',
    };
  }
  if (raw.includes('auth/too-many-requests')) {
    return {
      title: 'Terlalu Banyak Percobaan',
      message: 'Akses sementara dibatasi demi keamanan. Tunggu beberapa menit lalu coba lagi.',
    };
  }
  if (
    lower.includes('access_denied') ||
    lower.includes('403') ||
    lower.includes('verification') ||
    raw.includes('auth/user-cancelled')
  ) {
    return {
      title: 'Akses Google OAuth Dibatasi (Error 403)',
      actionKind: 'google_oauth_consent',
      message:
        'Aplikasi Google OAuth masih dalam mode Testing. Gunakan "Daftar Akun Baru via Email" di bawah, atau minta Admin menambahkan email Anda ke Test Users.',
    };
  }
  if (
    raw.includes('auth/popup-closed-by-user') ||
    raw.includes('auth/cancelled-popup-request')
  ) {
    return {
      title: 'Jendela Masuk Google Ditutup',
      actionKind: mode === 'google' ? 'switch_to_register' : undefined,
      message:
        'Jendela login Google ditutup sebelum selesai. Silakan daftar atau masuk menggunakan Email & Kata Sandi.',
    };
  }
  return {
    title: mode === 'register' ? 'Gagal Mendaftar Akun' : 'Gagal Masuk Akun',
    message: raw || 'Terjadi kendala saat proses autentikasi. Silakan coba lagi.',
  };
}

const CAPABILITY_ROWS = [
  { label: 'Dashboard, Grafik & Pencarian', key: 'canView' as const },
  { label: 'Ekspor CSV & Cetak Label QR', key: 'canExport' as const },
  { label: 'Tambah & Ubah Data Barang', key: 'canCreate' as const },
  { label: 'Ubah Status Operasional', key: 'canChangeStatus' as const },
  { label: 'Hapus Aset Inventaris', key: 'canDelete' as const },
  { label: 'Kelola Level Pengguna', key: 'canManageUsers' as const },
];

export function LoginScreen() {
  const { notifyError, notifyWarning, notifySuccess } = useNotification();
  const [emailSectionOpen, setEmailSectionOpen] = useState(false);
  const [emailMode, setEmailMode] = useState<EmailAuthMode>('login');
  const [fullName, setFullName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [oauthNoticeOpen, setOauthNoticeOpen] = useState(false);

  const [submitting, setSubmitting] = useState(false);
  const [googleLoading, setGoogleLoading] = useState(false);
  const emailPanelRef = useRef<HTMLDivElement | null>(null);
  const scrollTimerRef = useRef<number | null>(null);

  useEffect(() => {
    return () => {
      if (scrollTimerRef.current !== null) {
        window.clearTimeout(scrollTimerRef.current);
      }
    };
  }, []);

  const openEmailMode = (targetMode: EmailAuthMode) => {
    setEmailMode(targetMode);
    setEmailSectionOpen(true);
    if (scrollTimerRef.current !== null) {
      window.clearTimeout(scrollTimerRef.current);
    }
    scrollTimerRef.current = window.setTimeout(() => {
      scrollTimerRef.current = null;
      emailPanelRef.current?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }, 60);
  };

  const showAuthError = (err: unknown, mode: EmailAuthMode | 'google') => {
    const mapped = mapFirebaseAuthError(err, mode);
    if (mapped.actionKind === 'firebase_authorized_domains') {
      openEmailMode('login');
      notifyError(mapped.title, mapped.message, {
        secondaryAction: { label: 'Tambah Domain di Firebase', href: FIREBASE_AUTH_SETTINGS_URL },
      });
    } else if (mapped.actionKind === 'firebase_providers') {
      notifyError(mapped.title, mapped.message, {
        secondaryAction: { label: 'Buka Pengaturan Firebase', href: FIREBASE_AUTH_PROVIDERS_URL },
      });
    } else if (mapped.actionKind === 'google_oauth_consent') {
      setOauthNoticeOpen(true);
      notifyError(mapped.title, mapped.message, {
        secondaryAction: { label: 'Buka OAuth Consent Screen', href: GOOGLE_OAUTH_CONSENT_URL },
      });
    } else if (mapped.actionKind === 'switch_to_register') {
      notifyError(mapped.title, mapped.message, {
        secondaryAction: { label: 'Daftar via Email', onClick: () => openEmailMode('register') },
      });
    } else if (mapped.actionKind === 'switch_to_login') {
      notifyError(mapped.title, mapped.message, {
        secondaryAction: { label: 'Masuk Sekarang (Login)', onClick: () => openEmailMode('login') },
      });
    } else {
      notifyError(mapped.title, mapped.message);
    }
  };

  const handleEmailSubmit = async (e: FormEvent) => {
    e.preventDefault();

    if (emailMode === 'reset') {
      if (!email.trim()) {
        notifyWarning('Email Diperlukan', 'Masukkan alamat email akun yang ingin diatur ulang.');
        return;
      }
      setSubmitting(true);
      try {
        await sendAccountPasswordResetEmail(email);
        notifySuccess(
          'Tautan Reset Terkirim',
          `Email pengaturan ulang kata sandi telah dikirim ke ${email.trim()}.`,
          { sound: 'create' },
        );
        setEmailMode('login');
      } catch (err) {
        showAuthError(err, 'reset');
      } finally {
        setSubmitting(false);
      }
      return;
    }

    if (emailMode === 'register') {
      if (!fullName.trim()) {
        notifyWarning('Nama Lengkap Diperlukan', 'Silakan isi nama lengkap Anda.');
        return;
      }
      if (!email.trim() || !password) {
        notifyWarning('Data Belum Lengkap', 'Email dan kata sandi wajib diisi.');
        return;
      }
      if (password.length < 6) {
        notifyWarning('Kata Sandi Terlalu Pendek', 'Kata sandi minimal 6 karakter.');
        return;
      }
      if (password !== confirmPassword) {
        notifyWarning('Konfirmasi Sandi Tidak Cocok', 'Kata sandi dan konfirmasi harus sama.');
        return;
      }

      setSubmitting(true);
      try {
        await registerWithEmail(toTitleCase(fullName.trim()), email, password);
        notifySuccess(
          'Pendaftaran Akun Berhasil!',
          `Akun ${email.trim()} telah dibuat. Akun baru menunggu konfirmasi & persetujuan dari Admin Utama sebelum dapat masuk ke sistem.`,
          { sound: 'create' },
        );
        setEmailMode('login');
      } catch (err) {
        showAuthError(err, 'register');
      } finally {
        setSubmitting(false);
      }
      return;
    }

    if (!email.trim() || !password) {
      notifyWarning('Data Belum Lengkap', 'Email dan kata sandi wajib diisi.');
      return;
    }

    setSubmitting(true);
    try {
      const res = await signInWithEmail(email, password);
      const name = res.user.displayName || res.user.email || 'Pengguna';
      notifySuccess('Berhasil Masuk!', `Selamat datang kembali, ${name}!`);
    } catch (err) {
      showAuthError(err, 'login');
    } finally {
      setSubmitting(false);
    }
  };

  const handleGoogleLogin = async () => {
    setGoogleLoading(true);
    try {
      const res = await signInWithGoogle();
      const name = res.user.displayName || res.user.email || 'Pengguna';
      notifySuccess('Berhasil Masuk!', `Selamat datang kembali, ${name}!`);
    } catch (err) {
      showAuthError(err, 'google');
    } finally {
      setGoogleLoading(false);
    }
  };

  return (
    <div className="relative flex min-h-dvh flex-col overflow-hidden bg-slate-950 text-slate-100">
      {/* Dynamic ambient glowing backdrop accents */}
      <div className="pointer-events-none absolute -top-40 -left-40 h-[500px] w-[500px] rounded-full bg-blue-600/15 blur-[140px]" />
      <div className="pointer-events-none absolute top-1/4 -right-40 h-[550px] w-[550px] rounded-full bg-indigo-600/15 blur-[160px]" />
      <div className="pointer-events-none absolute -bottom-40 left-1/3 h-[450px] w-[450px] rounded-full bg-emerald-600/10 blur-[150px]" />

      {/* Header Navigation */}
      <header className="relative z-30 flex items-center justify-between gap-4 border-b border-slate-800/80 bg-slate-900/75 px-6 py-4 backdrop-blur-2xl sm:px-10">
        <BrandLogo size="md" />

        <nav className="hidden items-center gap-8 text-xs font-medium tracking-wide text-slate-300 md:flex">
          <a href="#login-panel" className="transition-colors hover:text-white">
            Portal Masuk
          </a>
          <a href="#level-akses" className="transition-colors hover:text-white">
            Matriks Otorisasi
          </a>
          <a href="#fitunggulan" className="transition-colors hover:text-white">
            Fitur Utama
          </a>
        </nav>

        <div className="flex items-center gap-2.5 shrink-0">
          <PWAInstallButton compact />
          <button
            type="button"
            onClick={() => openEmailMode('register')}
            className="hidden sm:inline-flex items-center gap-1.5 rounded-xl border border-slate-700/80 bg-slate-800/90 px-3.5 py-2 text-xs font-semibold text-slate-200 transition-all hover:border-slate-600 hover:bg-slate-800 hover:text-white cursor-pointer"
          >
            <UserPlus className="h-3.5 w-3.5 text-emerald-400" />
            <span>Daftar Akun</span>
          </button>

          <button
            type="button"
            onClick={handleGoogleLogin}
            disabled={googleLoading}
            className="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-700 px-4 py-2 text-xs font-semibold text-white shadow-lg shadow-blue-600/25 transition-all hover:brightness-110 active:scale-95 disabled:opacity-60 cursor-pointer"
          >
            <span>{googleLoading ? 'Menghubungkan...' : 'Masuk Google'}</span>
            <ArrowRight className="h-3.5 w-3.5" />
          </button>
        </div>
      </header>

      {/* Main Content */}
      <main className="relative z-10 mx-auto flex w-full max-w-7xl flex-1 flex-col justify-center px-4 py-10 sm:px-6 lg:py-16">
        <div className="grid grid-cols-1 items-stretch gap-10 lg:grid-cols-12 lg:gap-12">
          
          {/* Right/Top: Ultra-Modern Glassmorphic Login / Auth Card */}
          <section
            id="login-panel"
            className="order-1 flex flex-col justify-between rounded-3xl border border-slate-800/90 bg-gradient-to-b from-slate-900/95 via-slate-900/90 to-slate-950/95 p-6 shadow-2xl shadow-slate-950/70 backdrop-blur-3xl lg:order-2 lg:col-span-5 sm:p-8"
          >
            <div>
              <div className="mb-6">
                <div className="inline-flex items-center gap-1.5 rounded-full border border-blue-500/30 bg-blue-500/10 px-3 py-1 font-mono text-[11px] font-semibold text-blue-400">
                  <Sparkles className="h-3 w-3" />
                  <span>Autentikasi &amp; Kontrol Akses Aman</span>
                </div>
                <h2 className="mt-3 font-display text-xl font-bold tracking-tight text-white sm:text-2xl">
                  Portal Sistem Inventaris
                </h2>
                <p className="mt-1.5 text-xs text-slate-400 leading-relaxed">
                  Masuk menggunakan Akun Google organisasi atau Email &amp; Kata Sandi terdaftar.
                </p>
              </div>

              {/* Google OAuth Hero Button Box */}
              <div className="relative overflow-hidden rounded-2xl border border-blue-500/30 bg-gradient-to-br from-blue-950/40 via-slate-900/90 to-indigo-950/30 p-5 shadow-inner">
                <div className="flex items-center gap-3">
                  <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white shadow-md">
                    <svg className="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                      <path
                        fill="#4285F4"
                        d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"
                      />
                      <path
                        fill="#34A853"
                        d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"
                      />
                      <path
                        fill="#FBBC05"
                        d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"
                      />
                      <path
                        fill="#EA4335"
                        d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"
                      />
                    </svg>
                  </div>
                  <div>
                    <h3 className="font-display text-xs font-bold text-white uppercase tracking-wider">
                      Akun Google Organisasi
                    </h3>
                    <p className="mt-0.5 text-[11px] text-slate-400 leading-snug">
                      Masuk cepat dengan verifikasi akun Google terdaftar.
                    </p>
                  </div>
                </div>

                <button
                  type="button"
                  onClick={handleGoogleLogin}
                  disabled={googleLoading || submitting}
                  className="mt-4 flex w-full items-center justify-center gap-2.5 rounded-xl bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-700 px-4 py-3 text-xs font-bold text-white shadow-lg shadow-blue-600/30 transition-all hover:brightness-110 active:scale-[0.98] disabled:opacity-60 cursor-pointer"
                >
                  <span>{googleLoading ? 'Menghubungkan ke Google...' : 'Masuk dengan Google'}</span>
                  <ArrowRight className="h-4 w-4" />
                </button>

                {/* OAuth Consent Notice & Solution Toggle */}
                <div className="mt-3 rounded-xl border border-amber-500/25 bg-amber-950/30 px-3 py-2.5 text-[11px] leading-relaxed text-amber-100/90">
                  <div className="flex items-start justify-between gap-2">
                    <span className="flex items-center gap-1.5 font-semibold text-amber-300">
                      <AlertCircle className="h-3.5 w-3.5 shrink-0" />
                      <span>Kendala Masuk Google (Error 403)?</span>
                    </span>
                    <button
                      type="button"
                      onClick={() => setOauthNoticeOpen((prev) => !prev)}
                      className="shrink-0 text-[10px] font-semibold text-amber-300 underline hover:text-white cursor-pointer"
                    >
                      {oauthNoticeOpen ? 'Tutup info' : 'Lihat solusi'}
                    </button>
                  </div>

                  {oauthNoticeOpen && (
                    <div className="mt-2 space-y-2 border-t border-amber-500/20 pt-2 text-[11px] text-slate-300">
                      <p>
                        Jika muncul <em>Error 403 / Access blocked</em>, karena mode OAuth masih Testing.
                      </p>
                      <ul className="list-disc space-y-1 pl-4 text-slate-300">
                        <li>
                          Gunakan tombol <strong>Daftar Akun Baru via Email</strong> di bawah agar langsung dapat mendaftar tanpa blokir Google OAuth.
                        </li>
                        <li>
                          Atau hubungi Admin untuk menambahkan email Anda di{' '}
                          <a
                            href={GOOGLE_OAUTH_CONSENT_URL}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="font-semibold text-blue-300 underline hover:text-white"
                          >
                            Google Cloud Console
                          </a>
                          .
                        </li>
                      </ul>
                    </div>
                  )}

                  <div className="mt-2 flex flex-wrap items-center gap-2">
                    <button
                      type="button"
                      onClick={() => openEmailMode('register')}
                      className="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-2.5 py-1.5 text-[11px] font-semibold text-white transition-colors hover:bg-emerald-500 cursor-pointer"
                    >
                      <UserPlus className="h-3 w-3" />
                      <span>Daftar Akun Baru via Email</span>
                    </button>
                  </div>
                </div>
              </div>

              {/* Email & Password Section Accordion */}
              <div ref={emailPanelRef} className="mt-5 border-t border-slate-800/80 pt-5">
                <button
                  type="button"
                  onClick={() => setEmailSectionOpen((prev) => !prev)}
                  className="flex w-full items-center justify-between rounded-xl border border-slate-800 bg-slate-950/60 px-4 py-3 text-left text-xs font-semibold text-slate-300 transition-colors hover:border-slate-700 hover:bg-slate-800/80 hover:text-white cursor-pointer"
                  aria-expanded={emailSectionOpen}
                >
                  <span className="flex items-center gap-2">
                    <Mail className="h-4 w-4 text-blue-400" />
                    <span>Masuk / Daftar Akun dengan Email &amp; Kata Sandi</span>
                  </span>
                  {emailSectionOpen ? (
                    <ChevronUp className="h-4 w-4 text-slate-400" />
                  ) : (
                    <ChevronDown className="h-4 w-4 text-slate-400" />
                  )}
                </button>

                {emailSectionOpen && (
                  <div className="mt-4 space-y-4 rounded-2xl border border-slate-800 bg-slate-950/90 p-4 transition-all duration-200">
                    {/* Mode Tabs */}
                    <div
                      className="grid grid-cols-3 gap-1 rounded-xl border border-slate-800 bg-slate-900 p-1"
                      role="tablist"
                      aria-label="Mode autentikasi email"
                    >
                      <button
                        type="button"
                        role="tab"
                        aria-selected={emailMode === 'login'}
                        onClick={() => setEmailMode('login')}
                        className={`flex items-center justify-center gap-1.5 rounded-lg px-2 py-2 text-[11px] font-semibold transition-colors cursor-pointer ${
                          emailMode === 'login'
                            ? 'bg-blue-600 text-white shadow-sm'
                            : 'text-slate-400 hover:text-white'
                        }`}
                      >
                        <Mail className="h-3.5 w-3.5" />
                        <span>Masuk</span>
                      </button>
                      <button
                        type="button"
                        role="tab"
                        aria-selected={emailMode === 'register'}
                        onClick={() => setEmailMode('register')}
                        className={`flex items-center justify-center gap-1.5 rounded-lg px-2 py-2 text-[11px] font-semibold transition-colors cursor-pointer ${
                          emailMode === 'register'
                            ? 'bg-emerald-600 text-white shadow-sm'
                            : 'text-slate-400 hover:text-white'
                        }`}
                      >
                        <UserPlus className="h-3.5 w-3.5" />
                        <span>Daftar Baru</span>
                      </button>
                      <button
                        type="button"
                        role="tab"
                        aria-selected={emailMode === 'reset'}
                        onClick={() => setEmailMode('reset')}
                        className={`flex items-center justify-center gap-1.5 rounded-lg px-2 py-2 text-[11px] font-semibold transition-colors cursor-pointer ${
                          emailMode === 'reset'
                            ? 'bg-slate-700 text-white shadow-sm'
                            : 'text-slate-400 hover:text-white'
                        }`}
                      >
                        <KeyRound className="h-3.5 w-3.5" />
                        <span>Lupa Sandi</span>
                      </button>
                    </div>

                    {emailMode === 'register' && (
                      <div className="rounded-xl border border-blue-500/35 bg-blue-950/30 px-3 py-2.5 text-[11px] leading-relaxed text-blue-200">
                        Setiap pendaftaran akun baru akan otomatis masuk ke daftar antrean dan memerlukan <strong>konfirmasi &amp; persetujuan dari Admin Utama</strong> sebelum dapat digunakan.
                      </div>
                    )}

                    <form onSubmit={handleEmailSubmit} className="space-y-3.5">
                      {emailMode === 'register' && (
                        <div>
                          <label
                            htmlFor="auth-fullname"
                            className="mb-1 block text-xs font-medium text-slate-300"
                          >
                            Nama Lengkap
                          </label>
                          <div className="relative">
                            <UserIcon className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" />
                            <input
                              id="auth-fullname"
                              type="text"
                              required
                              maxLength={120}
                              value={fullName}
                              onChange={(e) => handleTitleCaseInput(e, setFullName)}
                              onCompositionEnd={(e) => handleTitleCaseCompositionEnd(e, setFullName)}
                              onBlur={() => setFullName((prev) => toTitleCase(prev))}
                              placeholder="Contoh: Ahmad Rijal"
                              className="w-full rounded-xl border border-slate-700 bg-slate-900 py-2.5 pl-9 pr-3 text-xs text-white placeholder:text-slate-500 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                            />
                          </div>
                        </div>
                      )}

                      <div>
                        <label
                          htmlFor="auth-email"
                          className="mb-1 block text-xs font-medium text-slate-300"
                        >
                          Alamat Email
                        </label>
                        <div className="relative">
                          <Mail className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" />
                          <input
                            id="auth-email"
                            type="email"
                            required
                            value={email}
                            onChange={(e) => setEmail(e.target.value)}
                            placeholder="nama@perusahaan.com"
                            className="w-full rounded-xl border border-slate-700 bg-slate-900 py-2.5 pl-9 pr-3 text-xs text-white placeholder:text-slate-500 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                          />
                        </div>
                      </div>

                      {emailMode !== 'reset' && (
                        <div>
                          <label
                            htmlFor="auth-password"
                            className="mb-1 block text-xs font-medium text-slate-300"
                          >
                            Kata Sandi
                          </label>
                          <div className="relative">
                            <Lock className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" />
                            <input
                              id="auth-password"
                              type={showPassword ? 'text' : 'password'}
                              required
                              minLength={6}
                              value={password}
                              onChange={(e) => setPassword(e.target.value)}
                              placeholder="Minimal 6 karakter"
                              className="w-full rounded-xl border border-slate-700 bg-slate-900 py-2.5 pl-9 pr-10 text-xs text-white placeholder:text-slate-500 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                            />
                            <button
                              type="button"
                              onClick={() => setShowPassword((prev) => !prev)}
                              className="absolute right-2.5 top-1/2 -translate-y-1/2 rounded p-1 text-slate-400 hover:text-white cursor-pointer"
                              aria-label={showPassword ? 'Sembunyikan sandi' : 'Lihat sandi'}
                            >
                              {showPassword ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
                            </button>
                          </div>
                        </div>
                      )}

                      {emailMode === 'register' && (
                        <div>
                          <label
                            htmlFor="auth-confirm-password"
                            className="mb-1 block text-xs font-medium text-slate-300"
                          >
                            Konfirmasi Kata Sandi
                          </label>
                          <div className="relative">
                            <Lock className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" />
                            <input
                              id="auth-confirm-password"
                              type={showPassword ? 'text' : 'password'}
                              required
                              minLength={6}
                              value={confirmPassword}
                              onChange={(e) => setConfirmPassword(e.target.value)}
                              placeholder="Ulangi kata sandi"
                              className="w-full rounded-xl border border-slate-700 bg-slate-900 py-2.5 pl-9 pr-3 text-xs text-white placeholder:text-slate-500 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                            />
                          </div>
                        </div>
                      )}

                      <button
                        type="submit"
                        disabled={submitting || googleLoading}
                        className={`w-full rounded-xl px-4 py-2.5 text-xs font-semibold text-white shadow-md transition-all disabled:opacity-60 cursor-pointer ${
                          emailMode === 'register'
                            ? 'bg-emerald-600 hover:bg-emerald-700 shadow-emerald-600/20'
                            : 'bg-blue-600 hover:bg-blue-700 shadow-blue-600/20'
                        }`}
                      >
                        {submitting
                          ? 'Memproses...'
                          : emailMode === 'register'
                            ? 'Daftar Akun Baru & Kirim Permintaan'
                            : emailMode === 'reset'
                              ? 'Kirim Tautan Reset Kata Sandi'
                              : 'Masuk dengan Email'}
                      </button>
                    </form>
                  </div>
                )}
              </div>
            </div>

            <div className="mt-6 rounded-2xl border border-slate-800 bg-slate-950/60 p-4 text-[11px] leading-relaxed text-slate-400">
              <strong className="font-semibold text-slate-200">
                Otorisasi Akun Baru:
              </strong>{' '}
              Setiap pendaftaran mandiri memerlukan persetujuan Admin Utama. Setelah disetujui, level akun diset otomatis ke <strong>Viewer</strong> atau operator.
            </div>
          </section>

          {/* Left/Bottom: Hero & Role Access Matrix */}
          <div className="order-2 flex flex-col justify-between gap-8 lg:order-1 lg:col-span-7">
            <div>
              <div className="inline-flex items-center gap-2 rounded-full border border-blue-500/30 bg-blue-500/10 px-3.5 py-1 text-xs font-semibold text-blue-300">
                <ShieldCheck className="h-4 w-4 text-blue-400" />
                <span>Manajemen Aset &amp; Inventaris Terintegrasi</span>
              </div>
              <h1 className="mt-4 font-display text-3xl font-extrabold tracking-tight text-white sm:text-5xl [text-wrap:balance]">
                Sistem Inventaris Profesional dengan Konfirmasi Admin Utama
              </h1>
              <p className="mt-4 text-sm leading-relaxed text-slate-300 sm:text-base">
                Kelola ribuan barang, pindai kode QR instan, pantau riwayat mutasi secara real-time, dan pastikan setiap akun baru diverifikasi dan disetujui oleh Admin Utama.
              </p>
            </div>

            {/* Feature Highlights */}
            <div id="fitunggulan" className="grid grid-cols-1 gap-4 sm:grid-cols-3">
              <div className="rounded-2xl border border-slate-800 bg-slate-900/80 p-4 shadow-sm backdrop-blur-md">
                <div className="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-500/10 text-blue-400 border border-blue-500/20">
                  <QrCode className="h-4.5 w-4.5" />
                </div>
                <h3 className="mt-3 font-display text-xs font-bold text-white uppercase tracking-wider">
                  Scan QR &amp; Label
                </h3>
                <p className="mt-1 text-[11px] text-slate-400 leading-snug">
                  Pemindai kamera &amp; galeri label cetak ukuran A4 &amp; thermal.
                </p>
              </div>

              <div className="rounded-2xl border border-slate-800 bg-slate-900/80 p-4 shadow-sm backdrop-blur-md">
                <div className="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                  <History className="h-4.5 w-4.5" />
                </div>
                <h3 className="mt-3 font-display text-xs font-bold text-white uppercase tracking-wider">
                  Riwayat Audit Mutasi
                </h3>
                <p className="mt-1 text-[11px] text-slate-400 leading-snug">
                  Pencatatan otomatis perubahan pemegang dan status barang.
                </p>
              </div>

              <div className="rounded-2xl border border-slate-800 bg-slate-900/80 p-4 shadow-sm backdrop-blur-md">
                <div className="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-500/10 text-indigo-400 border border-indigo-500/20">
                  <ShieldCheck className="h-4.5 w-4.5" />
                </div>
                <h3 className="mt-3 font-display text-xs font-bold text-white uppercase tracking-wider">
                  Persetujuan Admin
                </h3>
                <p className="mt-1 text-[11px] text-slate-400 leading-snug">
                  Konfirmasi terima atau tolak setiap pendaftaran akun baru.
                </p>
              </div>
            </div>

            {/* Role Access Matrix */}
            <section
              id="level-akses"
              className="overflow-hidden rounded-3xl border border-slate-800 bg-slate-900/90 shadow-xl backdrop-blur-xl"
            >
              <div className="border-b border-slate-800 px-5 py-4">
                <h2 className="font-display text-sm font-bold text-white">
                  Matriks Hak Akses per Level Pengguna
                </h2>
                <p className="mt-0.5 text-xs text-slate-400">
                  Pembagian kewenangan otomatis pada antarmuka dan aturan database Firestore.
                </p>
              </div>

              <div className="overflow-x-auto">
                <table className="w-full border-collapse text-left text-xs">
                  <thead>
                    <tr className="border-b border-slate-800 bg-slate-950/60 text-slate-400">
                      <th className="px-5 py-3 font-semibold">Hak Akses Modul</th>
                      {USER_ROLES.map((role) => (
                        <th
                          key={role}
                          className="px-3 py-3 text-center font-semibold text-white"
                        >
                          {ROLE_METADATA[role].label}
                        </th>
                      ))}
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-800/80">
                    {CAPABILITY_ROWS.map((row) => (
                      <tr key={row.key} className="hover:bg-slate-800/40">
                        <td className="px-5 py-2.5 font-medium text-slate-200">
                          {row.label}
                        </td>
                        {USER_ROLES.map((role) => {
                          const allowed = ROLE_METADATA[role][row.key];
                          return (
                            <td key={role} className="px-3 py-2.5 text-center">
                              {allowed ? (
                                <Check
                                  className="mx-auto h-4 w-4 text-emerald-400"
                                  aria-label="Diizinkan"
                                />
                              ) : (
                                <Minus
                                  className="mx-auto h-4 w-4 text-slate-600"
                                  aria-label="Tidak diizinkan"
                                />
                              )}
                            </td>
                          );
                        })}
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>

              <div className="grid grid-cols-1 divide-y divide-slate-800 border-t border-slate-800 bg-slate-950/40 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                <div className="p-4">
                  <div className="flex items-center gap-1.5 text-xs font-semibold text-white">
                    <Shield className="h-3.5 w-3.5 text-blue-400" />
                    <span>Admin Utama</span>
                  </div>
                  <p className="mt-1 text-[11px] leading-snug text-slate-400">
                    {ROLE_METADATA.admin.shortDesc}
                  </p>
                </div>
                <div className="p-4">
                  <div className="flex items-center gap-1.5 text-xs font-semibold text-white">
                    <UserCog className="h-3.5 w-3.5 text-emerald-400" />
                    <span>Operator</span>
                  </div>
                  <p className="mt-1 text-[11px] leading-snug text-slate-400">
                    {ROLE_METADATA.operator.shortDesc}
                  </p>
                </div>
                <div className="p-4">
                  <div className="flex items-center gap-1.5 text-xs font-semibold text-white">
                    <UserIcon className="h-3.5 w-3.5 text-slate-400" />
                    <span>Viewer</span>
                  </div>
                  <p className="mt-1 text-[11px] leading-snug text-slate-400">
                    {ROLE_METADATA.viewer.shortDesc}
                  </p>
                </div>
              </div>
            </section>
          </div>
        </div>
      </main>
    </div>
  );
}
