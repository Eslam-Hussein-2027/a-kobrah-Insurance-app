import { useQuery } from '@tanstack/react-query';
import { Link } from 'react-router';
import { ConfirmPaymentButton } from '../components/policy-actions';
import { Card, EmptyState, ErrorState, Loading, PageHeader, Table, Td } from '../components/ui';
import { api } from '../lib/api';
import { formatDate, formatMoney, monthName } from '../lib/format';
import { useOfferedProducts } from '../lib/products';
import type { AdminPolicy, RegulatorState, Stats } from '../lib/types';

function StatCard({ label, value, hint, tone = 'navy' }: { label: string; value: string | number; hint?: string; tone?: 'navy' | 'warn' | 'ok' | 'bad' }) {
  const colors = { navy: 'text-navy', warn: 'text-warn', ok: 'text-ok', bad: 'text-bad' };
  return (
    <div className="rounded-2xl border border-line bg-white p-5">
      <p className="text-sm text-muted">{label}</p>
      <p className={`mt-2 text-2xl font-bold whitespace-nowrap ${colors[tone]}`}>{value}</p>
      {hint && <p className="mt-1 text-xs text-muted">{hint}</p>}
    </div>
  );
}

function RevenueChart({ months }: { months: Stats['monthly'] }) {
  const max = Math.max(1, ...months.map((m) => Number(m.revenue)));
  return (
    <div className="flex items-end gap-3" role="img" aria-label="الإيرادات الشهرية">
      {months.map((m) => {
        const value = Number(m.revenue);
        return (
          <div key={m.month} className="flex flex-1 flex-col items-center gap-2">
            <span className="ltr text-xs font-bold text-navy">{value > 0 ? value.toLocaleString('en-US') : ''}</span>
            <div className="flex h-36 w-full items-end">
              <div className="w-full rounded-t-lg bg-gradient-to-t from-navy to-brand" style={{ height: `${Math.max(3, Math.round((value / max) * 144))}px` }} />
            </div>
            <span className="text-xs text-muted">{monthName(m.month)}</span>
            <span className="text-[11px] text-muted">
              <span className="ltr">{m.policies}</span> وثيقة
            </span>
          </div>
        );
      })}
    </div>
  );
}

export function OverviewPage() {
  const stats = useQuery({ queryKey: ['stats'], queryFn: () => api<Stats>('/admin/stats').then((r) => r.data) });
  const pending = useQuery({
    queryKey: ['policies', { status: 'PENDING_PAYMENT', page: 1, search: '' }],
    queryFn: () => api<AdminPolicy[]>('/admin/policies', { query: { status: 'PENDING_PAYMENT' } }),
  });
  const { instant, onRequest } = useOfferedProducts();
  const regulator = useQuery({
    queryKey: ['regulator'],
    queryFn: () => api<RegulatorState>('/admin/regulator').then((r) => r.data),
  });

  if (stats.isPending) return <Loading />;
  if (stats.isError) return <ErrorState message={stats.error.message} onRetry={() => stats.refetch()} />;
  const s = stats.data;

  return (
    <>
      <PageHeader title="الرئيسية" subtitle="نظرة عامة على الوثائق والإيرادات" />

      {regulator.data && regulator.data.mode !== 'off' && <RegulatorPanel state={regulator.data} />}

      <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <StatCard label="الوثائق السارية" value={s.policies.active} hint={`صدرت هذا الشهر: ${s.policies.issued_this_month}`} tone="ok" />
        <StatCard label="بانتظار الدفع" value={s.policies.pending_payment} tone="warn" />
        <StatCard label="إيرادات هذا الشهر" value={formatMoney(s.revenue.this_month)} />
        <StatCard label="إجمالي الإيرادات" value={formatMoney(s.revenue.total)} hint={`إلكتروني ${formatMoney(s.revenue.online)} · مكتب ${formatMoney(s.revenue.office)}`} />
        <StatCard label="العملاء" value={s.customers} />
        <StatCard label="المركبات المسجلة" value={s.vehicles} hint={`وثائق منتهية: ${s.policies.expired}`} />
        <Link to="/requests?status=SUBMITTED" className="rounded-2xl focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
          <StatCard
            label="طلبات تحتاج رد"
            value={s.open_requests}
            hint={onRequest.map((p) => p.name).join('، ')}
            tone={s.open_requests > 0 ? 'warn' : 'navy'}
          />
        </Link>
        {instant.length > 1 && (
          <StatCard
            label="سارية حسب المنتج"
            value={instant.map((p) => s.active_by_product[p.code] ?? 0).join(' / ')}
            hint={instant.map((p) => p.name).join(' / ')}
          />
        )}
        <StatCard label="مبالغ تحتاج استرداد" value={s.refunds_required} tone={s.refunds_required > 0 ? 'bad' : 'navy'} />
      </div>

      <div className="mt-6 grid gap-6 xl:grid-cols-5">
        <Card title="الإيرادات خلال آخر 6 أشهر" className="xl:col-span-2">
          <RevenueChart months={s.monthly} />
        </Card>

        <Card
          title="وثائق بانتظار الدفع"
          className="xl:col-span-3"
          actions={
            <Link to="/policies?status=PENDING_PAYMENT" className="text-sm font-bold text-brand hover:underline">
              عرض الكل
            </Link>
          }
        >
          {pending.isPending ? (
            <Loading />
          ) : pending.isError ? (
            <ErrorState message={pending.error.message} />
          ) : pending.data.data.length === 0 ? (
            <EmptyState message="لا توجد وثائق بانتظار الدفع" />
          ) : (
            <div className="-m-5">
              <Table head={['رقم الوثيقة', 'العميل', 'القسط', 'تاريخ الطلب', '']}>
                {pending.data.data.slice(0, 6).map((p) => (
                  <tr key={p.id}>
                    <Td>
                      <Link to={`/policies/${p.id}`} className="ltr font-bold text-navy hover:underline">
                        {p.policy_no}
                      </Link>
                    </Td>
                    <Td>{p.customer?.name}</Td>
                    <Td>{formatMoney(p.premium)}</Td>
                    <Td ltr>{formatDate(p.created_at)}</Td>
                    <Td className="text-end">
                      <ConfirmPaymentButton policy={p} compact />
                    </Td>
                  </tr>
                ))}
              </Table>
            </div>
          )}
        </Card>
      </div>
    </>
  );
}

const MODE_LABELS: Record<RegulatorState['mode'], string> = {
  off: 'غير مفعّل',
  inquiry: 'أسعار وتصنيفات رسمية — الإصدار من الشركة (تجربة)',
  live: 'الإصدار من منظومة الهيئة',
};

/** The link with the Insurance Supervisory Authority: mode, the company's pool of codes, policies waiting. */
function RegulatorPanel({ state }: { state: RegulatorState }) {
  return (
    <Card title="الربط مع هيئة الإشراف على التأمين" className="mb-6">
      <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <StatCard label="وضع الربط" value={state.mode === 'live' ? 'مباشر' : 'تجريبي'} hint={MODE_LABELS[state.mode]} />
        <StatCard
          label="الرموز المتاحة"
          value={state.pool ? state.pool.unused.toLocaleString('en-US') : '—'}
          hint={state.pool ? `من ${state.pool.total.toLocaleString('en-US')} · مستخدمة ${state.pool.used.toLocaleString('en-US')}` : 'تعذّر الاتصال بالهيئة'}
          tone={state.low_pool ? 'bad' : 'ok'}
        />
        <Link to="/policies?status=ISSUING" className="rounded-2xl focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
          <StatCard
            label="مدفوعة بانتظار الإصدار"
            value={state.issuing.total}
            hint={state.issuing.failed > 0 ? `رفضتها الهيئة: ${state.issuing.failed}` : undefined}
            tone={state.issuing.failed > 0 ? 'bad' : state.issuing.total > 0 ? 'warn' : 'navy'}
          />
        </Link>
        <StatCard label="مفتاح الربط (API)" value={state.configured ? 'مضبوط' : 'غير مضبوط'} tone={state.configured ? 'ok' : 'bad'} />
      </div>
      {state.low_pool && <p className="mt-4 text-sm font-bold text-bad">رصيد رموز الوثائق منخفض: اطلب تخصيص رموز إضافية من الهيئة.</p>}
      {state.live_blocked_by_test_payments && (
        <p className="mt-4 text-sm font-bold text-bad">
          الدفع في وضع التجربة: لا تُرسل الوثائق للهيئة حتى يُفعّل الدفع الحقيقي (DPAY_SANDBOX=false).
        </p>
      )}
    </Card>
  );
}
