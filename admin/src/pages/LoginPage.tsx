import type { FormEvent } from 'react';
import { useEffect, useState } from 'react';
import { Navigate, useNavigate } from 'react-router';
import type { CodeSent } from '../auth/AuthContext';
import { useAuth } from '../auth/AuthContext';
import { Button, Input } from '../components/ui';
import { ApiError, UNEXPECTED_ERROR } from '../lib/api';

/** Western digits for the code, whatever keyboard was used. */
const toWesternDigits = (value: string) =>
  value.replace(/[٠-٩]/g, (d) => String(d.charCodeAt(0) - 0x0660)).replace(/[۰-۹]/g, (d) => String(d.charCodeAt(0) - 0x06f0));

/**
 * Dashboard sign-in in two steps: phone + password, then the code texted to that phone.
 */
export function LoginPage() {
  const { user, login, verifyCode } = useAuth();
  const navigate = useNavigate();
  const [phone, setPhone] = useState('');
  const [password, setPassword] = useState('');
  const [step, setStep] = useState<CodeSent | null>(null);
  const [code, setCode] = useState('');
  const [wait, setWait] = useState(0);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);

  // Countdown before another code can be asked for.
  useEffect(() => {
    if (wait <= 0) return;
    const timer = window.setTimeout(() => setWait((s) => s - 1), 1000);
    return () => window.clearTimeout(timer);
  }, [wait]);

  if (user) return <Navigate to="/" replace />;

  const run = async (action: () => Promise<void>) => {
    setLoading(true);
    setError(null);
    try {
      await action();
    } catch (err) {
      setError(err instanceof ApiError ? err : new ApiError(UNEXPECTED_ERROR, 0));
    } finally {
      setLoading(false);
    }
  };

  const sendPassword = () =>
    run(async () => {
      const sent = await login(phone.trim(), password);
      if (sent === null) {
        navigate('/', { replace: true });
        return;
      }
      setStep(sent);
      setCode('');
      setWait(sent.resendAfter);
    });

  const submitPassword = (e: FormEvent) => {
    e.preventDefault();
    void sendPassword();
  };

  const submitCode = (e: FormEvent) => {
    e.preventDefault();
    if (!step) return;
    void run(async () => {
      await verifyCode(step.challenge, toWesternDigits(code.trim()));
      navigate('/', { replace: true });
    });
  };

  const fieldError = error?.field('code') ?? error?.field('phone') ?? error?.field('password');

  return (
    <div className="flex min-h-screen items-center justify-center p-4">
      <form onSubmit={step ? submitCode : submitPassword} className="w-full max-w-sm rounded-2xl border border-line bg-white p-8">
        <img src="/logo.png" alt="العربية الكبرى للتأمين" className="mx-auto mb-6 h-14" />
        <h1 className="text-center text-xl font-bold text-navy">لوحة تحكم الموظفين</h1>

        {step ? (
          <>
            <p className="mb-6 mt-1 text-center text-sm text-muted">
              أرسلنا رمز تحقق إلى جوالك <span className="ltr font-bold text-navy">{step.phoneHint}</span>
            </p>
            <Input
              label="رمز التحقق"
              ltr
              inputMode="numeric"
              autoComplete="one-time-code"
              maxLength={6}
              placeholder="••••••"
              value={code}
              onChange={(e) => setCode(e.target.value)}
              autoFocus
              required
            />
          </>
        ) : (
          <>
            <p className="mb-6 mt-1 text-center text-sm text-muted">سجّل الدخول برقم الهاتف وكلمة المرور</p>
            <div className="space-y-4">
              <Input label="رقم الهاتف" ltr inputMode="tel" autoComplete="username" placeholder="09XXXXXXXX" value={phone} onChange={(e) => setPhone(e.target.value)} required />
              <Input label="كلمة المرور" ltr type="password" autoComplete="current-password" value={password} onChange={(e) => setPassword(e.target.value)} required />
            </div>
          </>
        )}

        {error && <p className="mt-4 rounded-xl bg-bad/10 px-3 py-2 text-sm text-bad">{fieldError ?? error.message}</p>}

        <Button type="submit" loading={loading} className="mt-6 w-full py-3">
          {step ? 'تأكيد الرمز' : 'دخول'}
        </Button>

        {step && (
          <div className="mt-4 flex items-center justify-between text-sm">
            <button
              type="button"
              className="font-bold text-brand disabled:cursor-not-allowed disabled:text-muted"
              disabled={wait > 0 || loading}
              onClick={() => void sendPassword()}
            >
              {wait > 0 ? (
                <>
                  إعادة الإرسال بعد <span className="ltr">{wait}</span> ث
                </>
              ) : (
                'إعادة إرسال الرمز'
              )}
            </button>
            <button
              type="button"
              className="text-muted hover:text-navy"
              onClick={() => {
                setStep(null);
                setError(null);
                setPassword('');
              }}
            >
              تغيير الرقم
            </button>
          </div>
        )}
      </form>
    </div>
  );
}
