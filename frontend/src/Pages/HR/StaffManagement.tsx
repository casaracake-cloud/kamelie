import React, { useState } from 'react';
import { Layout } from '../../Shared/Layout';
import { motion, AnimatePresence } from 'framer-motion';
import { Link, usePage, useForm } from '@inertiajs/react';
import { Users, Star, DollarSign, Target, Plus, X, CreditCard, Clock, MapPin, Camera, QrCode, Copy, Printer } from 'lucide-react';
import axios from 'axios';

interface Employee {
  id: string;
  first_name: string;
  last_name: string;
  job_title: string;
  photo_url: string;
  stars_accumulated: number;
}

export default function StaffManagement() {
  const { employees, attendances = [] } = usePage().props as any;
  const [selectedUser, setSelectedUser] = useState<Employee | null>(null);
  const [modalType, setModalType] = useState<'task' | 'payment' | 'manual_attendance' | null>(null);
  const [activeTab, setActiveTab] = useState<'staff' | 'attendance'>('staff');
  const [attendanceQr, setAttendanceQr] = useState<string | null>(null);
  const [creatingAttendanceQr, setCreatingAttendanceQr] = useState(false);

  const { data: taskData, setData: setTaskData, post: postTask, reset: resetTask, processing: taskProcessing } = useForm({
    title: '',
    reward_stars: 1,
    assigned_to_user_id: ''
  });

  const { data: paymentData, setData: setPaymentData, post: postPayment, reset: resetPayment, processing: paymentProcessing } = useForm({
    amount: '',
    concept: '',
    payment_date: new Date().toISOString().split('T')[0],
    user_id: ''
  });

  const { data: manualData, setData: setManualData, post: postManual, reset: resetManual, processing: manualProcessing } = useForm({
    user_id: '',
    date: new Date().toISOString().split('T')[0],
    clock_in_time: '08:00',
    clock_out_time: ''
  });

  const openModal = (type: 'task' | 'payment' | 'manual_attendance', user: Employee | null = null) => {
    setSelectedUser(user);
    setModalType(type);
    if (user && type === 'task') {
      setTaskData('assigned_to_user_id', user.id);
    } else if (user && type === 'payment') {
      setPaymentData('user_id', user.id);
    } else if (user && type === 'manual_attendance') {
      setManualData('user_id', user.id);
    }
  };

  const handleTaskSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    postTask('/hr/tasks', {
      onSuccess: () => {
        setModalType(null);
        resetTask();
      }
    });
  };

  const handlePaymentSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    postPayment('/hr/payments', {
      onSuccess: () => {
        setModalType(null);
        resetPayment();
      }
    });
  };

  const handleManualSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    postManual('/attendance/manual', {
      onSuccess: () => {
        setModalType(null);
        resetManual();
      }
    });
  };

  const handleCreateAttendanceQr = async () => {
    const name = window.prompt('Nombre del punto de asistencia', 'Tienda principal');
    if (!name?.trim()) return;

    setCreatingAttendanceQr(true);
    try {
      const response = await axios.post('/api/v1/hr/attendance-sites', { name: name.trim() });
      setAttendanceQr(response.data.attendance_url);
    } catch (error: any) {
      window.alert(error.response?.data?.message || 'No se pudo crear el QR de asistencia.');
    } finally {
      setCreatingAttendanceQr(false);
    }
  };

  return (
    <Layout>
      <div className="p-6 md:p-8 max-w-7xl mx-auto space-y-8">
        <div>
          <h1 className="text-3xl font-bold text-gray-900 flex items-center gap-3">
            <Users className="text-indigo-500" size={32} />
            Gestión de Personal
          </h1>
          <p className="text-gray-500 mt-2">
            Administra a tu equipo, revisa su rendimiento, asigna tareas y registra pagos.
          </p>
        </div>

        <div className="flex flex-wrap justify-end gap-3">
          <Link
            href="/hr/payroll"
            className="inline-flex items-center justify-center gap-2 rounded-xl border border-indigo-200 bg-white px-4 py-3 text-sm font-bold text-indigo-700 shadow-sm transition-colors hover:bg-indigo-50"
          >
            <DollarSign size={18} />
            Planilla mensual
          </Link>
          <button
            type="button"
            onClick={handleCreateAttendanceQr}
            disabled={creatingAttendanceQr}
            className="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-bold text-white shadow-sm transition-colors hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60"
          >
            <QrCode size={18} />
            {creatingAttendanceQr ? 'Creando QR…' : 'Crear QR de asistencia'}
          </button>
        </div>

        {/* Tabs */}
        <div className="flex space-x-4 border-b border-gray-200">
          <button
            onClick={() => setActiveTab('staff')}
            className={`pb-4 px-2 font-medium text-sm transition-colors relative ${activeTab === 'staff' ? 'text-indigo-600' : 'text-gray-500 hover:text-gray-700'}`}
          >
            Personal
            {activeTab === 'staff' && <motion.div layoutId="activeTab" className="absolute bottom-0 left-0 right-0 h-0.5 bg-indigo-600" />}
          </button>
          <button
            onClick={() => setActiveTab('attendance')}
            className={`pb-4 px-2 font-medium text-sm transition-colors relative flex items-center gap-2 ${activeTab === 'attendance' ? 'text-indigo-600' : 'text-gray-500 hover:text-gray-700'}`}
          >
            <Clock size={16} />
            Control de Asistencia
            {activeTab === 'attendance' && <motion.div layoutId="activeTab" className="absolute bottom-0 left-0 right-0 h-0.5 bg-indigo-600" />}
          </button>
        </div>

        {activeTab === 'staff' ? (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
          {employees?.map((emp: Employee) => (
            <motion.div 
              key={emp.id}
              whileHover={{ y: -4 }}
              className="bg-white/80 backdrop-blur-xl rounded-3xl shadow-sm border border-gray-100 overflow-hidden relative group"
            >
              <div className="p-6 text-center">
                <div className="w-20 h-20 mx-auto rounded-full bg-gradient-to-br from-indigo-100 to-purple-100 flex items-center justify-center text-indigo-700 text-2xl font-bold mb-4 shadow-inner relative">
                  {emp.photo_url ? (
                    <img src={emp.photo_url} alt={emp.first_name} className="w-full h-full rounded-full object-cover" />
                  ) : (
                    <>{emp.first_name.charAt(0)}{emp.last_name.charAt(0)}</>
                  )}
                  <div className="absolute -bottom-2 -right-2 bg-white rounded-full p-1 shadow-sm border border-gray-100">
                    <div className="bg-yellow-400 text-yellow-900 text-[10px] font-bold px-1.5 py-0.5 rounded-full flex items-center gap-0.5">
                      <Star size={10} fill="currentColor" /> {emp.stars_accumulated}
                    </div>
                  </div>
                </div>
                <h3 className="text-lg font-bold text-gray-900">{emp.first_name} {emp.last_name}</h3>
                <p className="text-sm text-indigo-600 font-medium">{emp.job_title || 'Personal'}</p>
              </div>

              <div className="px-4 py-3 bg-gray-50/50 border-t border-gray-50 flex items-center justify-center gap-2">
                <button 
                  onClick={() => openModal('task', emp)}
                  className="flex-1 flex flex-col items-center gap-1 p-2 rounded-xl text-gray-500 hover:bg-white hover:text-indigo-600 transition-colors shadow-sm opacity-80 hover:opacity-100"
                >
                  <Target size={18} />
                  <span className="text-[10px] font-semibold uppercase tracking-wider">Tarea</span>
                </button>
                <button 
                  onClick={() => openModal('payment', emp)}
                  className="flex-1 flex flex-col items-center gap-1 p-2 rounded-xl text-gray-500 hover:bg-white hover:text-emerald-600 transition-colors shadow-sm opacity-80 hover:opacity-100"
                >
                  <DollarSign size={18} />
                  <span className="text-[10px] font-semibold uppercase tracking-wider">Pago</span>
                </button>
              </div>
            </motion.div>
          ))}
        </div>
        ) : (
        <div className="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
          <div className="p-6 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
            <h3 className="font-bold text-gray-900">Historial de Asistencia</h3>
            <button onClick={() => openModal('manual_attendance', employees?.[0] || null)} className="px-4 py-2 bg-indigo-50 text-indigo-700 rounded-xl font-medium text-sm hover:bg-indigo-100 transition-colors flex items-center gap-2">
              <Plus size={16} />
              Ajuste Manual
            </button>
          </div>
          <div className="overflow-x-auto">
            <table className="w-full text-left border-collapse">
              <thead>
                <tr className="bg-gray-50/50 text-gray-500 text-xs uppercase tracking-wider border-b border-gray-100">
                  <th className="p-4 font-medium">Empleado</th>
                  <th className="p-4 font-medium">Fecha</th>
                  <th className="p-4 font-medium">Entrada</th>
                  <th className="p-4 font-medium">Salida</th>
                  <th className="p-4 font-medium">Método</th>
                </tr>
              </thead>
              <tbody className="text-sm divide-y divide-gray-50">
                {attendances?.length === 0 ? (
                  <tr>
                    <td colSpan={5} className="p-8 text-center text-gray-400">
                      No hay registros de asistencia todavía.
                    </td>
                  </tr>
                ) : (
                  attendances?.map((att: any) => (
                    <tr key={att.id} className="hover:bg-gray-50/50 transition-colors group">
                      <td className="p-4 font-medium text-gray-900">{att.first_name} {att.last_name}</td>
                      <td className="p-4 text-gray-600">{att.date}</td>
                      <td className="p-4">
                        <div className="flex items-center gap-2">
                          <span className="font-semibold text-emerald-600">{att.clock_in_time || '--:--'}</span>
                          {att.clock_in_photo_url && (
                            <div className="group/photo relative">
                              <Camera size={14} className="text-gray-400 cursor-pointer" />
                              <div className="absolute z-10 hidden group-hover/photo:block bottom-full left-1/2 -translate-x-1/2 mb-2 w-32 bg-white rounded-lg shadow-xl border border-gray-100 overflow-hidden">
                                <img src={att.clock_in_photo_url} alt="Selfie" className="w-full h-auto" />
                              </div>
                            </div>
                          )}
                        </div>
                      </td>
                      <td className="p-4">
                        <div className="flex items-center gap-2">
                          <span className="font-semibold text-gray-600">{att.clock_out_time || '--:--'}</span>
                        </div>
                      </td>
                      <td className="p-4">
                        {att.is_manual_override ? (
                          <span className="px-2 py-1 bg-yellow-100 text-yellow-800 rounded text-xs font-medium border border-yellow-200">Ajuste Manual</span>
                        ) : (
                          <span className="px-2 py-1 bg-blue-50 text-blue-700 rounded text-xs font-medium border border-blue-100 flex items-center w-max gap-1">
                            <MapPin size={12} /> QR + GPS
                          </span>
                        )}
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </div>
        )}

        {attendanceQr && (
          <div className="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4">
            <div className="w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl">
              <div className="mb-4 flex items-center justify-between text-left">
                <div>
                  <h2 className="text-xl font-bold text-gray-900">QR fijo de asistencia</h2>
                  <p className="mt-1 text-sm text-gray-500">Entrada y salida del personal</p>
                </div>
                <button type="button" onClick={() => setAttendanceQr(null)} className="rounded-full p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700" aria-label="Cerrar QR">
                  <X size={20} />
                </button>
              </div>
              <img
                src={`https://api.qrserver.com/v1/create-qr-code/?size=320x320&data=${encodeURIComponent(attendanceQr)}`}
                alt="QR fijo para registrar asistencia"
                className="mx-auto h-64 w-64 rounded-xl border border-gray-100 bg-white p-2"
              />
              <p className="mt-4 text-sm text-gray-600">Imprímelo y colócalo en la entrada. Cada persona escanea este mismo QR para registrar su entrada y su salida.</p>
              <div className="mt-5 flex gap-3">
                <button type="button" onClick={() => navigator.clipboard.writeText(attendanceQr)} className="flex flex-1 items-center justify-center gap-2 rounded-xl bg-indigo-50 px-3 py-2.5 text-sm font-bold text-indigo-700 hover:bg-indigo-100">
                  <Copy size={16} /> Copiar enlace
                </button>
                <button type="button" onClick={() => window.print()} className="flex flex-1 items-center justify-center gap-2 rounded-xl bg-gray-900 px-3 py-2.5 text-sm font-bold text-white hover:bg-black">
                  <Printer size={16} /> Imprimir
                </button>
              </div>
            </div>
          </div>
        )}

        {/* Modal Tarea / Pago */}
        <AnimatePresence>
          {modalType && (
            <>
              <motion.div
                initial={{ opacity: 0 }}
                animate={{ opacity: 1 }}
                exit={{ opacity: 0 }}
                className="fixed inset-0 bg-gray-900/40 backdrop-blur-sm z-40"
                onClick={() => setModalType(null)}
              />
            <div className="fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0 flex items-center justify-center pointer-events-none">
              <motion.div
                initial={{ opacity: 0, scale: 0.95, y: 20 }}
                animate={{ opacity: 1, scale: 1, y: 0 }}
                exit={{ opacity: 0, scale: 0.95, y: 20 }}
                className="w-full max-w-md bg-white rounded-2xl shadow-2xl overflow-hidden pointer-events-auto"
              >
                <div className="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
                  <h2 className="text-xl font-bold text-gray-900 flex items-center gap-2">
                    {modalType === 'task' && <Target size={20} className="text-indigo-600" />}
                    {modalType === 'payment' && <CreditCard size={20} className="text-emerald-600" />}
                    {modalType === 'manual_attendance' && <Clock size={20} className="text-indigo-600" />}
                    {modalType === 'task' ? 'Asignar Tarea' : modalType === 'payment' ? 'Registrar Pago' : 'Ajuste de Asistencia'}
                  </h2>
                  <button onClick={() => setModalType(null)} className="text-gray-400 hover:text-gray-600 bg-white rounded-full p-1 shadow-sm border border-gray-100">
                    <X size={20} />
                  </button>
                </div>

                <div className="px-6 py-3 bg-indigo-50/50 border-b border-indigo-100 flex items-center gap-3">
                  <div className="w-8 h-8 rounded-full bg-indigo-200 flex items-center justify-center text-indigo-700 text-xs font-bold">
                    {modalType === 'manual_attendance' ? <Users size={14}/> : <>{selectedUser?.first_name?.charAt(0) || ''}{selectedUser?.last_name?.charAt(0) || ''}</>}
                  </div>
                  <p className="text-sm font-medium text-indigo-900">
                    {modalType === 'manual_attendance' ? 'Ajuste Manual' : <>Para: <span className="font-bold">{selectedUser?.first_name || ''} {selectedUser?.last_name || ''}</span></>}
                  </p>
                </div>

                {modalType === 'task' ? (
                  <form onSubmit={handleTaskSubmit} className="p-6 space-y-4">
                    <div>
                      <label className="block text-sm font-medium text-gray-700 mb-1.5">Descripción de la Tarea</label>
                      <input type="text" required placeholder="Ej. Limpiar vitrinas" className="w-full px-4 py-2 border border-gray-200 rounded-xl outline-none focus:ring-2 focus:ring-indigo-500" value={taskData.title} onChange={e => setTaskData('title', e.target.value)} />
                    </div>
                    <div>
                      <label className="block text-sm font-medium text-gray-700 mb-1.5">Estrellas de Recompensa</label>
                      <input type="number" required min="1" max="10" className="w-full px-4 py-2 border border-gray-200 rounded-xl outline-none focus:ring-2 focus:ring-indigo-500" value={taskData.reward_stars} onChange={e => setTaskData('reward_stars', parseInt(e.target.value))} />
                    </div>
                    <div className="flex justify-end gap-3 pt-4 border-t border-gray-100">
                      <button type="button" onClick={() => setModalType(null)} className="px-5 py-2.5 rounded-xl font-medium text-gray-600 hover:bg-gray-100">Cancelar</button>
                      <button type="submit" disabled={taskProcessing} className="px-5 py-2.5 rounded-xl font-medium text-white bg-indigo-600 hover:bg-indigo-700">Asignar Tarea</button>
                    </div>
                  </form>
                ) : modalType === 'payment' ? (
                  <form onSubmit={handlePaymentSubmit} className="p-6 space-y-4">
                    <div>
                      <label className="block text-sm font-medium text-gray-700 mb-1.5">Monto (Bs)</label>
                      <input type="number" required step="0.01" placeholder="0.00" className="w-full px-4 py-2 border border-gray-200 rounded-xl outline-none focus:ring-2 focus:ring-emerald-500" value={paymentData.amount} onChange={e => setPaymentData('amount', e.target.value)} />
                    </div>
                    <div>
                      <label className="block text-sm font-medium text-gray-700 mb-1.5">Concepto</label>
                      <select required className="w-full px-4 py-2 border border-gray-200 rounded-xl outline-none focus:ring-2 focus:ring-emerald-500 bg-white" value={paymentData.concept} onChange={e => setPaymentData('concept', e.target.value)}>
                        <option value="">Seleccionar...</option>
                        <option value="Sueldo">Sueldo Quincenal / Mensual</option>
                        <option value="Adelanto">Adelanto</option>
                        <option value="Bono">Bono de Rendimiento</option>
                      </select>
                    </div>
                    <div>
                      <label className="block text-sm font-medium text-gray-700 mb-1.5">Fecha de Pago</label>
                      <input type="date" required className="w-full px-4 py-2 border border-gray-200 rounded-xl outline-none focus:ring-2 focus:ring-emerald-500" value={paymentData.payment_date} onChange={e => setPaymentData('payment_date', e.target.value)} />
                    </div>
                    <div className="flex justify-end gap-3 pt-4 border-t border-gray-100">
                      <button type="button" onClick={() => setModalType(null)} className="px-5 py-2.5 rounded-xl font-medium text-gray-600 hover:bg-gray-100">Cancelar</button>
                      <button type="submit" disabled={paymentProcessing} className="px-5 py-2.5 rounded-xl font-medium text-white bg-emerald-600 hover:bg-emerald-700">Registrar Pago</button>
                    </div>
                  </form>
                ) : (
                  <form onSubmit={handleManualSubmit} className="p-6 space-y-4">
                    <div>
                      <label htmlFor="manual-attendance-employee" className="block text-sm font-medium text-gray-700 mb-1.5">Empleado</label>
                      <select id="manual-attendance-employee" required className="w-full px-4 py-2 border border-gray-200 rounded-xl outline-none focus:ring-2 focus:ring-indigo-500 bg-white" value={manualData.user_id} onChange={e => setManualData('user_id', e.target.value)}>
                        {employees?.map((emp: Employee) => (
                          <option key={emp.id} value={emp.id}>{emp.first_name} {emp.last_name}</option>
                        ))}
                      </select>
                    </div>
                    <div>
                      <label htmlFor="manual-attendance-date" className="block text-sm font-medium text-gray-700 mb-1.5">Fecha</label>
                      <input id="manual-attendance-date" type="date" required className="w-full px-4 py-2 border border-gray-200 rounded-xl outline-none focus:ring-2 focus:ring-indigo-500" value={manualData.date} onChange={e => setManualData('date', e.target.value)} />
                    </div>
                    <div className="grid grid-cols-2 gap-4">
                      <div>
                        <label htmlFor="manual-attendance-clock-in" className="block text-sm font-medium text-gray-700 mb-1.5">Hora Entrada</label>
                        <input id="manual-attendance-clock-in" type="time" required className="w-full px-4 py-2 border border-gray-200 rounded-xl outline-none focus:ring-2 focus:ring-indigo-500" value={manualData.clock_in_time} onChange={e => setManualData('clock_in_time', e.target.value)} />
                      </div>
                      <div>
                        <label htmlFor="manual-attendance-clock-out" className="block text-sm font-medium text-gray-700 mb-1.5">Hora Salida (Opcional)</label>
                        <input id="manual-attendance-clock-out" type="time" className="w-full px-4 py-2 border border-gray-200 rounded-xl outline-none focus:ring-2 focus:ring-indigo-500" value={manualData.clock_out_time} onChange={e => setManualData('clock_out_time', e.target.value)} />
                      </div>
                    </div>
                    <div className="flex justify-end gap-3 pt-4 border-t border-gray-100">
                      <button type="button" onClick={() => setModalType(null)} className="px-5 py-2.5 rounded-xl font-medium text-gray-600 hover:bg-gray-100">Cancelar</button>
                      <button type="submit" disabled={manualProcessing} className="px-5 py-2.5 rounded-xl font-medium text-white bg-indigo-600 hover:bg-indigo-700">Guardar Ajuste</button>
                    </div>
                  </form>
                )}
              </motion.div>
            </div>
            </>
          )}
        </AnimatePresence>
      </div>
    </Layout>
  );
}
