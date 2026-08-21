import React, { useMemo, useState } from 'react';
import { Link, router, useForm } from '@inertiajs/react';
import { CalendarDays, ChevronLeft, Clock3, CreditCard, Pencil, ReceiptText, X } from 'lucide-react';
import { Layout } from '../../Shared/Layout';

type Frequency = 'monthly' | 'weekly' | 'daily' | 'hourly';

type DailyRow = {
  date: string;
  scheduled_start: string | null;
  scheduled_end: string | null;
  clock_in_time: string | null;
  clock_out_time: string | null;
  worked_minutes: number;
  late_minutes: number;
  status: 'on_time' | 'late' | 'manual';
};

type PayrollEmployee = {
  user_id: string;
  name: string;
  job_title: string | null;
  work_start_time: string | null;
  work_end_time: string | null;
  work_days: string[];
  payment_frequency: Frequency;
  base_pay_rate: number;
  scheduled_days: number;
  attended_days: number;
  late_count: number;
  late_minutes: number;
  worked_minutes: number;
  suggested_amount: number;
  paid_amount: number;
  payment_status: 'pending' | 'partial' | 'paid';
  stars_accumulated: number;
  daily_rows: DailyRow[];
};

type Props = {
  month: string;
  payroll: PayrollEmployee[];
  lateToleranceMinutes: number;
};

const DAYS = [
  ['monday', 'Lun'], ['tuesday', 'Mar'], ['wednesday', 'Mié'], ['thursday', 'Jue'],
  ['friday', 'Vie'], ['saturday', 'Sáb'], ['sunday', 'Dom'],
] as const;

const frequencyLabel: Record<Frequency, string> = {
  monthly: 'Mensual', weekly: 'Semanal', daily: 'Por día', hourly: 'Por hora',
};

const money = (value: number) => `Bs. ${Number(value || 0).toFixed(2)}`;
const hours = (minutes: number) => `${Math.floor(minutes / 60)} h ${minutes % 60} min`;
const time = (value: string | null) => value ? value.slice(0, 5) : '—';

export default function Payroll({ month, payroll, lateToleranceMinutes }: Props) {
  const [selected, setSelected] = useState<PayrollEmployee | null>(null);
  const [configuring, setConfiguring] = useState<PayrollEmployee | null>(null);
  const [paying, setPaying] = useState<PayrollEmployee | null>(null);
  const [resetting, setResetting] = useState(false);

  const configForm = useForm({
    payment_frequency: 'monthly' as Frequency,
    base_pay_rate: '0',
    work_start_time: '08:00',
    work_end_time: '17:00',
    work_days: [] as string[],
  });
  const payForm = useForm({
    amount: '',
    payroll_period: `${month}-01`,
    payment_date: new Date().toISOString().slice(0, 10),
    notes: '',
  });
  const resetForm = useForm({
    payroll_period: `${month}-01`,
    confirmation: '',
  });

  const totals = useMemo(() => payroll.reduce((total, employee) => ({
    proposed: total.proposed + employee.suggested_amount,
    paid: total.paid + employee.paid_amount,
    late: total.late + employee.late_minutes,
  }), { proposed: 0, paid: 0, late: 0 }), [payroll]);

  const changeMonth = (value: string) => router.get('/hr/payroll', { month: value }, { preserveState: false });

  const openConfig = (employee: PayrollEmployee) => {
    setConfiguring(employee);
    configForm.setData({
      payment_frequency: employee.payment_frequency,
      base_pay_rate: String(employee.base_pay_rate || 0),
      work_start_time: time(employee.work_start_time) === '—' ? '08:00' : time(employee.work_start_time),
      work_end_time: time(employee.work_end_time) === '—' ? '17:00' : time(employee.work_end_time),
      work_days: employee.work_days || [],
    });
  };

  const saveConfig = (event: React.FormEvent) => {
    event.preventDefault();
    if (!configuring) return;
    configForm.put(`/hr/payroll/${configuring.user_id}/profile`, {
      onSuccess: () => setConfiguring(null),
    });
  };

  const openPayment = (employee: PayrollEmployee) => {
    setPaying(employee);
    payForm.setData({
      amount: String(Math.max(0, employee.suggested_amount - employee.paid_amount).toFixed(2)),
      payroll_period: `${month}-01`,
      payment_date: new Date().toISOString().slice(0, 10),
      notes: '',
    });
  };

  const savePayment = (event: React.FormEvent) => {
    event.preventDefault();
    if (!paying) return;
    payForm.post(`/hr/payroll/${paying.user_id}/pay`, { onSuccess: () => setPaying(null) });
  };

  const openReset = () => {
    resetForm.setData({ payroll_period: `${month}-01`, confirmation: '' });
    setResetting(true);
  };

  const resetPeriod = (event: React.FormEvent) => {
    event.preventDefault();
    resetForm.delete('/hr/payroll/reset', { onSuccess: () => setResetting(false) });
  };

  return (
    <Layout>
      <div className="mx-auto max-w-7xl space-y-6 p-5 md:p-8">
        <div className="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
          <div>
            <Link href="/hr/employees" className="mb-3 inline-flex items-center gap-1 text-sm font-medium text-indigo-600 hover:text-indigo-800"><ChevronLeft size={16} /> Volver a personal</Link>
            <h1 className="flex items-center gap-3 text-3xl font-bold text-gray-900"><ReceiptText className="text-indigo-600" size={32} /> Planilla mensual</h1>
            <p className="mt-2 text-gray-500">Control de horarios, atrasos y pagos. La tolerancia máxima es de {lateToleranceMinutes} minutos.</p>
          </div>
          <div className="flex flex-wrap items-end gap-3">
            <label className="rounded-xl border border-gray-200 bg-white px-4 py-3 shadow-sm">
              <span className="mb-1 block text-xs font-bold uppercase tracking-wide text-gray-500">Mes de planilla</span>
              <input type="month" value={month} onChange={(event) => changeMonth(event.target.value)} className="border-0 bg-transparent p-0 font-semibold text-gray-900 outline-none" />
            </label>
            <button type="button" onClick={openReset} className="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-bold text-red-700 transition hover:bg-red-100">Reiniciar mes de prueba</button>
          </div>
        </div>

        <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
          <Summary label="Pago propuesto" value={money(totals.proposed)} tone="indigo" />
          <Summary label="Pagado en el mes" value={money(totals.paid)} tone="green" />
          <Summary label="Minutos de atraso" value={`${totals.late} min`} tone="amber" />
        </div>

        <div className="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
          <div className="border-b border-gray-100 px-5 py-4">
            <h2 className="font-bold text-gray-900">Resumen por colaborador</h2>
            <p className="mt-1 text-sm text-gray-500">Configura días y tipo de pago una sola vez; cada mes se calcula la asistencia real.</p>
          </div>
          <div className="overflow-x-auto">
            <table className="min-w-[1080px] w-full text-left text-sm">
              <thead className="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                <tr><th className="px-5 py-3">Colaborador</th><th className="px-4 py-3">Jornada / pago</th><th className="px-4 py-3">Asistencia</th><th className="px-4 py-3">Atrasos</th><th className="px-4 py-3">Horas</th><th className="px-4 py-3">Planilla</th><th className="px-4 py-3">Acciones</th></tr>
              </thead>
              <tbody className="divide-y divide-gray-100">
                {payroll.map((employee) => <tr key={employee.user_id} className="hover:bg-gray-50/70">
                  <td className="px-5 py-4"><div className="font-bold text-gray-900">{employee.name}</div><div className="mt-1 text-xs text-indigo-600">{employee.job_title || 'Personal'} · ★ {employee.stars_accumulated}</div></td>
                  <td className="px-4 py-4"><div className="font-semibold">{frequencyLabel[employee.payment_frequency]}</div><div className="text-xs text-gray-500">{money(employee.base_pay_rate)} {employee.payment_frequency === 'hourly' ? '/ hora' : employee.payment_frequency === 'daily' ? '/ día' : employee.payment_frequency === 'weekly' ? '/ semana' : '/ mes'}</div></td>
                  <td className="px-4 py-4"><div className="font-semibold text-gray-900">{employee.attended_days} / {employee.scheduled_days || '—'} días</div><div className="text-xs text-gray-500">{time(employee.work_start_time)}–{time(employee.work_end_time)}</div></td>
                  <td className="px-4 py-4"><div className={employee.late_minutes ? 'font-bold text-amber-700' : 'font-semibold text-emerald-600'}>{employee.late_count ? `${employee.late_count} con atraso` : 'Sin atrasos'}</div><div className="text-xs text-gray-500">{employee.late_minutes} min acumulados</div></td>
                  <td className="px-4 py-4 font-semibold text-gray-800">{hours(employee.worked_minutes)}</td>
                  <td className="px-4 py-4"><div className="font-bold text-gray-900">{money(employee.suggested_amount)}</div><div className={`mt-1 inline-flex rounded-full px-2 py-0.5 text-xs font-bold ${employee.payment_status === 'paid' ? 'bg-emerald-50 text-emerald-700' : employee.payment_status === 'partial' ? 'bg-amber-50 text-amber-700' : 'bg-gray-100 text-gray-600'}`}>{employee.payment_status === 'paid' ? 'Pagado' : employee.payment_status === 'partial' ? `Pagado ${money(employee.paid_amount)}` : 'Pendiente'}</div></td>
                  <td className="px-4 py-4"><div className="flex gap-2"><button onClick={() => setSelected(employee)} className="rounded-lg border border-gray-200 px-3 py-2 font-medium text-gray-700 hover:bg-gray-100">Detalle</button><button onClick={() => openConfig(employee)} className="rounded-lg border border-indigo-100 bg-indigo-50 p-2 text-indigo-700 hover:bg-indigo-100" title="Configurar"><Pencil size={16} /></button><button onClick={() => openPayment(employee)} className="rounded-lg bg-indigo-600 px-3 py-2 font-bold text-white hover:bg-indigo-700">Pagar</button></div></td>
                </tr>)}
              </tbody>
            </table>
          </div>
        </div>
      </div>

      {selected && <Modal title={`Planilla de ${selected.name}`} close={() => setSelected(null)}>
        <div className="grid grid-cols-2 gap-3 rounded-xl bg-indigo-50 p-4 text-sm md:grid-cols-4"><Metric label="Días asistidos" value={String(selected.attended_days)} /><Metric label="Atrasos" value={`${selected.late_count} / ${selected.late_minutes} min`} /><Metric label="Horas reales" value={hours(selected.worked_minutes)} /><Metric label="Pago propuesto" value={money(selected.suggested_amount)} /></div>
        <div className="mt-5 overflow-x-auto"><table className="min-w-[650px] w-full text-left text-sm"><thead className="border-b text-xs uppercase text-gray-500"><tr><th className="py-3">Fecha</th><th>Horario</th><th>Entrada</th><th>Salida</th><th>Horas</th><th>Resultado</th></tr></thead><tbody className="divide-y">{selected.daily_rows.length ? selected.daily_rows.map((row) => <tr key={row.date}><td className="py-3 font-medium">{row.date}</td><td>{time(row.scheduled_start)}–{time(row.scheduled_end)}</td><td>{time(row.clock_in_time)}</td><td>{time(row.clock_out_time)}</td><td>{hours(row.worked_minutes)}</td><td><span className={`rounded-full px-2 py-1 text-xs font-bold ${row.status === 'late' ? 'bg-amber-50 text-amber-700' : row.status === 'manual' ? 'bg-blue-50 text-blue-700' : 'bg-emerald-50 text-emerald-700'}`}>{row.status === 'late' ? `Atraso ${row.late_minutes} min` : row.status === 'manual' ? 'Ajuste manual' : 'En hora'}</span></td></tr>) : <tr><td colSpan={6} className="py-8 text-center text-gray-500">No hay marcaciones en este mes.</td></tr>}</tbody></table></div>
      </Modal>}

      {configuring && <Modal title={`Configurar jornada de ${configuring.name}`} close={() => setConfiguring(null)}>
        <form onSubmit={saveConfig} className="space-y-5"><p className="rounded-xl bg-amber-50 p-3 text-sm text-amber-800">La tolerancia queda fijada en máximo {lateToleranceMinutes} minutos para todas las personas.</p><div className="grid gap-4 sm:grid-cols-2"><Field label="Tipo de pago"><select value={configForm.data.payment_frequency} onChange={(e) => configForm.setData('payment_frequency', e.target.value as Frequency)} className="input"><option value="monthly">Mensual</option><option value="weekly">Semanal</option><option value="daily">Por día trabajado</option><option value="hourly">Por hora trabajada</option></select></Field><Field label="Monto base (Bs.)"><input type="number" min="0" step="0.01" value={configForm.data.base_pay_rate} onChange={(e) => configForm.setData('base_pay_rate', e.target.value)} className="input" required /></Field><Field label="Hora de entrada"><input type="time" value={configForm.data.work_start_time} onChange={(e) => configForm.setData('work_start_time', e.target.value)} className="input" /></Field><Field label="Hora de salida"><input type="time" value={configForm.data.work_end_time} onChange={(e) => configForm.setData('work_end_time', e.target.value)} className="input" /></Field></div><div><p className="mb-2 text-sm font-bold text-gray-700">Días que normalmente trabaja</p><div className="flex flex-wrap gap-2">{DAYS.map(([day, label]) => <button type="button" key={day} onClick={() => configForm.setData('work_days', configForm.data.work_days.includes(day) ? configForm.data.work_days.filter((value) => value !== day) : [...configForm.data.work_days, day])} className={`rounded-lg px-3 py-2 text-sm font-bold ${configForm.data.work_days.includes(day) ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'}`}>{label}</button>)}</div><p className="mt-2 text-xs text-gray-500">Ejemplo: una cajera que viene solo sábado y domingo marca esos dos días.</p></div><button disabled={configForm.processing} className="w-full rounded-xl bg-indigo-600 py-3 font-bold text-white hover:bg-indigo-700 disabled:opacity-50">Guardar configuración</button></form>
      </Modal>}

      {paying && <Modal title={`Registrar pago a ${paying.name}`} close={() => setPaying(null)}><form onSubmit={savePayment} className="space-y-4"><p className="rounded-xl bg-gray-50 p-3 text-sm text-gray-600">Monto propuesto: <strong>{money(paying.suggested_amount)}</strong>. Puedes modificarlo: los atrasos informan la decisión, pero no descuentan automáticamente.</p><Field label="Monto a pagar (Bs.)"><input type="number" min="0.01" step="0.01" value={payForm.data.amount} onChange={(e) => payForm.setData('amount', e.target.value)} className="input" required /></Field><Field label="Fecha de pago"><input type="date" value={payForm.data.payment_date} onChange={(e) => payForm.setData('payment_date', e.target.value)} className="input" required /></Field><Field label="Nota opcional"><textarea value={payForm.data.notes} onChange={(e) => payForm.setData('notes', e.target.value)} className="input min-h-20" placeholder="Ej.: pago semanal, bono, ajuste..." /></Field><button disabled={payForm.processing} className="w-full rounded-xl bg-emerald-600 py-3 font-bold text-white hover:bg-emerald-700 disabled:opacity-50"><CreditCard className="mr-2 inline" size={18} /> Registrar pago</button></form></Modal>}

      {resetting && <Modal title="Reiniciar mes de prueba" close={() => setResetting(false)}><form onSubmit={resetPeriod} className="space-y-4"><div className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800"><strong>Acción irreversible.</strong> Se borrarán solamente las asistencias, fotos de marcación y pagos del mes <strong>{month}</strong>. También se revertirán las estrellas generadas por esas asistencias. No uses esto para cerrar un mes real.</div><Field label={`Escribe REINICIAR ${month} para confirmar`}><input value={resetForm.data.confirmation} onChange={(event) => resetForm.setData('confirmation', event.target.value)} className="input" placeholder={`REINICIAR ${month}`} autoComplete="off" required /></Field><button disabled={resetForm.processing || resetForm.data.confirmation.trim().toUpperCase() !== `REINICIAR ${month}`} className="w-full rounded-xl bg-red-600 py-3 font-bold text-white hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-50">Borrar datos de prueba del mes</button></form></Modal>}
    </Layout>
  );
}

function Summary({ label, value, tone }: { label: string; value: string; tone: 'indigo' | 'green' | 'amber' }) { const classes = { indigo: 'bg-indigo-50 text-indigo-700', green: 'bg-emerald-50 text-emerald-700', amber: 'bg-amber-50 text-amber-700' }; return <div className={`rounded-2xl p-5 ${classes[tone]}`}><p className="text-sm font-semibold opacity-75">{label}</p><p className="mt-1 text-2xl font-bold">{value}</p></div>; }
function Metric({ label, value }: { label: string; value: string }) { return <div><p className="text-xs font-semibold text-gray-500">{label}</p><p className="mt-1 font-bold text-gray-900">{value}</p></div>; }
function Field({ label, children }: { label: string; children: React.ReactNode }) { return <label className="block text-sm font-bold text-gray-700"><span className="mb-1.5 block">{label}</span>{children}</label>; }
function Modal({ title, close, children }: { title: string; close: () => void; children: React.ReactNode }) { return <div className="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/50 p-4"><div className="max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white p-5 shadow-2xl md:p-6"><div className="mb-5 flex items-start justify-between gap-4"><h2 className="text-xl font-bold text-gray-900">{title}</h2><button onClick={close} className="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700"><X size={20} /></button></div>{children}</div></div>; }
