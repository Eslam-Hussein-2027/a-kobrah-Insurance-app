import { useQuery } from '@tanstack/react-query';
import { Link, useParams } from 'react-router';
import { CancelPolicyButton, ConfirmPaymentButton, PrintPolicyButton } from '../components/policy-actions';
import { Badge, Card, EmptyState, ErrorState, Field, Loading, PageHeader, StatusBadge, Table, Td } from '../components/ui';
import { api } from '../lib/api';
import { failureReasonLabel, formatDate, formatDateTime, formatMoney } from '../lib/format';
import type { AdminPolicy } from '../lib/types';

/** Charges on a compulsory motor policy (backend config/insurance.php → policy.fees). */
const FEE_LABELS: Record<string, string> = {
  tax: 'الضريبة',
  supervision: 'رسوم الإشراف',
  stamp: 'الدمغة',
  issuance: 'رسوم الإصدار',
};

const FACTOR_LABELS: Record<string, string> = {
  vehicle_age: 'عمر المركبة',
  engine_cc: 'سعة المحرك',
  claims_history: 'سجل المطالبات',
};

export function PolicyDetailsPage() {
  const { id } = useParams();
  const query = useQuery({
    queryKey: ['policy', id],
    queryFn: () => api<AdminPolicy>(`/admin/policies/${id}`).then((r) => r.data),
  });

  if (query.isPending) return <Loading />;
  if (query.isError) return <ErrorState message={query.error.message} onRetry={() => query.refetch()} />;
  const p = query.data;
  const isPending = p.status.value === 'PENDING_PAYMENT';

  return (
    <>
      <PageHeader
        title={`الوثيقة ${p.policy_no}`}
        actions={
          <div className="flex flex-wrap gap-2">
            {isPending && <ConfirmPaymentButton policy={p} />}
            {p.status.value === 'ACTIVE' && <PrintPolicyButton policy={p} />}
            {p.verification_url && (
              <a
                href={p.verification_url}
                target="_blank"
                rel="noreferrer"
                className="inline-flex items-center rounded-xl border border-line bg-white px-4 py-2.5 text-sm font-bold text-navy hover:bg-page"
              >
                صفحة التحقق (QR)
              </a>
            )}
            {isPending && <CancelPolicyButton policy={p} />}
          </div>
        }
      />

      <div className="grid gap-6 lg:grid-cols-3">
        <Card title="بيانات الوثيقة">
          <Field label="الحالة">
            <StatusBadge status={p.status} />
          </Field>
          <Field label="نوع التأمين">{p.title}</Field>
          <Field label="تاريخ البداية">
            <span className="ltr">{formatDate(p.start_date)}</span>
          </Field>
          <Field label="تاريخ النهاية">
            <span className="ltr">{formatDate(p.end_date)}</span>
          </Field>
          <Field label="تاريخ الإصدار">
            <span className="ltr">{formatDateTime(p.issued_at)}</span>
          </Field>
          <Field label="القسط">
            <span className="whitespace-nowrap text-base text-navy">{formatMoney(p.premium)}</span>
          </Field>
        </Card>

        <Card title="العميل">
          {p.customer && (
            <>
              <Field label="الاسم">
                <Link to={`/customers/${p.customer.id}`} className="text-brand hover:underline">
                  {p.customer.name}
                </Link>
              </Field>
              <Field label="الهاتف">
                <span className="ltr">{p.customer.phone}</span>
              </Field>
              <Field label="الرقم الوطني">
                <span className="ltr">{p.customer.national_id ?? '—'}</span>
              </Field>
            </>
          )}
        </Card>

        {p.travel ? (
          <Card title="الرحلة">
            <Field label="الوجهة">{p.travel.zone?.label}</Field>
            <Field label="مدة الرحلة">
              <span className="ltr">{p.travel.days}</span> يومًا
            </Field>
            <Field label="عدد المسافرين">
              <span className="ltr">{p.travel.travellers.length}</span>
            </Field>
          </Card>
        ) : (
          <Card title="المركبة">
            {p.vehicle && (
              <>
                <Field label="اسم المالك">{p.vehicle.owner_name ?? '—'}</Field>
                <Field label="عنوان المالك">{p.vehicle.owner_address ?? '—'}</Field>
                <Field label="رقم اللوحة">
                  <span className="ltr">{p.vehicle.plate_no}</span>
                </Field>
                <Field label="رقم الهيكل">
                  <span className="ltr">{p.vehicle.vin}</span>
                </Field>
                <Field label="نوع المركبة والطراز">
                  <span className="ltr">
                    {p.vehicle.make} {p.vehicle.model}
                  </span>
                </Field>
                <Field label="سنة الصنع">
                  <span className="ltr">{p.vehicle.year}</span>
                </Field>
                <Field label="سعة المحرك">
                  <span className="ltr">{p.vehicle.engine_cc}</span> سي سي
                </Field>
                <Field label="القوة بالحصان">
                  <span className="ltr">{p.vehicle.horsepower ?? '—'}</span>
                </Field>
                <Field label="اللون">{p.vehicle.color?.label ?? '—'}</Field>
                <Field label="بلد الصنع">{p.vehicle.country_of_origin?.label ?? '—'}</Field>
                <Field label="الغرض من الترخيص">{p.vehicle.license_purpose?.label ?? '—'}</Field>
                <Field label="عدد الركاب">{p.vehicle.seats ?? '—'}</Field>
                {p.vehicle.payload_tons && <Field label="الحمولة">{p.vehicle.payload_tons} طن</Field>}
                <Field label="جهة الترخيص">{p.vehicle.licensing_authority?.label ?? '—'}</Field>
              </>
            )}
          </Card>
        )}
      </div>

      {p.travel && (
        <Card title="المسافرون" className="mt-6">
          <div className="-m-5">
            <Table head={['#', 'الاسم', 'تاريخ الميلاد', 'رقم الجواز']}>
              {p.travel.travellers.map((t, index) => (
                <tr key={t.passport_no}>
                  <Td ltr>{index + 1}</Td>
                  <Td>{t.full_name}</Td>
                  <Td ltr>{formatDate(t.birth_date)}</Td>
                  <Td ltr>{t.passport_no}</Td>
                </tr>
              ))}
            </Table>
          </div>
        </Card>
      )}

      <div className="mt-6 grid gap-6 lg:grid-cols-3">
        <Card title="تفاصيل التسعير عند الإصدار">
          {p.pricing_snapshot?.price_per_traveller ? (
            <>
              <Field label="سعر الفرد">
                <span className="whitespace-nowrap">{formatMoney(p.pricing_snapshot.price_per_traveller)}</span>
              </Field>
              <Field label="عدد المسافرين">
                <span className="ltr">× {p.pricing_snapshot.travellers}</span>
              </Field>
              <Field label="القسط">
                <span className="whitespace-nowrap text-navy">{formatMoney(p.pricing_snapshot.premium)}</span>
              </Field>
            </>
          ) : p.pricing_snapshot ? (
            <>
              <Field label="السعر الأساسي">
                <span className="whitespace-nowrap">{formatMoney(p.pricing_snapshot.base_price ?? '0')}</span>
              </Field>
              {p.pricing_snapshot.factors?.map((f) => (
                <Field key={f.type} label={`${FACTOR_LABELS[f.type] ?? f.type} (${f.input})`}>
                  <span className="ltr">× {f.multiplier}</span>
                </Field>
              ))}
              {p.pricing_snapshot.net_premium && (
                <Field label="صافي القسط">
                  <span className="whitespace-nowrap">{formatMoney(p.pricing_snapshot.net_premium)}</span>
                </Field>
              )}
              {p.pricing_snapshot.fees?.map((fee) => (
                <Field key={fee.key} label={FEE_LABELS[fee.key] ?? fee.key}>
                  <span className="whitespace-nowrap">{formatMoney(fee.amount)}</span>
                </Field>
              ))}
              <Field label="الإجمالي">
                <span className="whitespace-nowrap text-navy">{formatMoney(p.pricing_snapshot.premium)}</span>
              </Field>
            </>
          ) : (
            <EmptyState message="لا توجد تفاصيل" />
          )}
        </Card>

        <Card title="سجل المدفوعات" className="lg:col-span-2">
          {!p.payments?.length ? (
            <EmptyState message="لا توجد مدفوعات بعد" />
          ) : (
            <div className="-m-5">
              <Table head={['التاريخ', 'المبلغ', 'الطريقة', 'المرجع', 'الحالة', 'أكدها']}>
                {p.payments.map((pay) => (
                  <tr key={pay.id}>
                    <Td ltr>{formatDateTime(pay.paid_at ?? pay.created_at)}</Td>
                    <Td>{formatMoney(pay.amount)}</Td>
                    <Td>{pay.method.label}</Td>
                    <Td ltr>{pay.reference ?? '—'}</Td>
                    <Td>
                      <div className="flex flex-wrap items-center gap-1.5">
                        <StatusBadge status={pay.status} />
                        {pay.requires_refund && <Badge tone="bad">يحتاج استرداد</Badge>}
                        {failureReasonLabel(pay.failure_reason) && <span className="text-xs text-muted">{failureReasonLabel(pay.failure_reason)}</span>}
                      </div>
                    </Td>
                    <Td>{pay.confirmed_by ?? '—'}</Td>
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
