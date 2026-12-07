import React, { useCallback, useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { api } from '../../api';
import PageTitle from '../../components/PageTitle';
import { IconChevronDown, IconChevronRight } from '../../components/icons';
import DecryptionWarningBanner from '../../components/admin/DecryptionWarningBanner';
import SendEmailModal from '../../components/admin/SendEmailModal';
import { useAdminToast } from '../../contexts/AdminToastContext';

function clientTypeLabel(type, t) {
  if (type === 'person') return t('admin.clients.type_person');
  if (type === 'company') return t('admin.clients.type_company');
  return type || '';
}

function addressTypeLabel(type, t) {
  if (type === 'shipping') return t('profile.address_type_shipping');
  if (type === 'installation') return t('profile.address_type_installation');
  return t('profile.address_type_other');
}

const emptyContactForm = {
  name: '',
  surname: '',
  phone: '',
  phone2: '',
  email: '',
  is_primary: false,
};

const emptyAddressForm = {
  type: 'shipping',
  label: '',
  street: '',
  city: '',
  province: '',
  postal_code: '',
  is_primary: false,
};

export default function AdminClientShowPage() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const { showSuccess } = useAdminToast();
  const { id } = useParams();
  const [client, setClient] = useState(null);
  const [loaded, setLoaded] = useState(false);
  const [loadError, setLoadError] = useState('');
  const [sendEmailModalOpen, setSendEmailModalOpen] = useState(false);
  const [contactsOpen, setContactsOpen] = useState(true);
  const [addressesOpen, setAddressesOpen] = useState(true);

  const [type, setType] = useState('person');
  const [identification, setIdentification] = useState('');
  const [loginEmail, setLoginEmail] = useState('');
  const [isActive, setIsActive] = useState(true);
  const [saving, setSaving] = useState(false);
  const [submitError, setSubmitError] = useState('');
  const [saveConfirmOpen, setSaveConfirmOpen] = useState(false);
  const [anonymizeConfirmOpen, setAnonymizeConfirmOpen] = useState(false);
  const [anonymizing, setAnonymizing] = useState(false);

  const [contactModal, setContactModal] = useState(null);
  const [contactForm, setContactForm] = useState(emptyContactForm);
  const [contactSaving, setContactSaving] = useState(false);
  const [contactError, setContactError] = useState('');
  const [deactivateContactId, setDeactivateContactId] = useState(null);

  const [addressModal, setAddressModal] = useState(null);
  const [addressForm, setAddressForm] = useState(emptyAddressForm);
  const [addressSaving, setAddressSaving] = useState(false);
  const [addressError, setAddressError] = useState('');
  const [deactivateAddressId, setDeactivateAddressId] = useState(null);

  const applyClient = useCallback((data) => {
    setClient(data);
    setType(data.type || 'person');
    setIdentification(data.identification ?? '');
    setLoginEmail(data.login_email ?? '');
    setIsActive(!!data.is_active);
  }, []);

  const fetchClient = useCallback(async () => {
    if (!id) return;
    try {
      const { data } = await api.get(`admin/clients/${id}`);
      if (data.success) applyClient(data.data);
      else setLoadError(t('common.error'));
    } catch (err) {
      if (err.response?.status === 401) navigate('/admin/login');
      else setLoadError(err.response?.data?.message || t('common.error'));
    } finally {
      setLoaded(true);
    }
  }, [id, navigate, t, applyClient]);

  useEffect(() => {
    fetchClient();
  }, [fetchClient]);

  const performSave = async () => {
    setSubmitError('');
    setSaving(true);
    try {
      const { data } = await api.put(`admin/clients/${id}`, {
        type,
        identification: identification.trim() || null,
        login_email: loginEmail.trim(),
        is_active: isActive,
      });
      if (data.success) {
        applyClient(data.data);
        showSuccess(t('common.saved'));
        setSaveConfirmOpen(false);
      } else {
        setSubmitError(data.message || t('common.error'));
      }
    } catch (err) {
      const errors = err.response?.data?.errors;
      const first =
        errors?.login_email?.[0] ||
        errors?.identification?.[0] ||
        errors?.type?.[0] ||
        err.response?.data?.message;
      setSubmitError(first || t('common.error'));
    } finally {
      setSaving(false);
    }
  };

  const performAnonymize = async () => {
    setAnonymizing(true);
    setSubmitError('');
    try {
      const { data } = await api.post(`admin/clients/${id}/anonymize`);
      if (data.success) {
        applyClient(data.data);
        showSuccess(t('admin.clients.anonymize_success'));
        setAnonymizeConfirmOpen(false);
      } else {
        setSubmitError(data.message || t('common.error'));
      }
    } catch (err) {
      setSubmitError(err.response?.data?.message || t('common.error'));
    } finally {
      setAnonymizing(false);
    }
  };

  const openContactModal = (contact = null) => {
    setContactError('');
    if (contact) {
      setContactModal({ id: contact.id });
      setContactForm({
        name: contact.name ?? '',
        surname: contact.surname ?? '',
        phone: contact.phone ?? '',
        phone2: contact.phone2 ?? '',
        email: contact.email ?? '',
        is_primary: !!contact.is_primary,
      });
    } else {
      setContactModal({ id: null });
      setContactForm({ ...emptyContactForm });
    }
  };

  const saveContact = async (e) => {
    e.preventDefault();
    setContactError('');
    setContactSaving(true);
    try {
      const payload = {
        name: contactForm.name.trim(),
        surname: contactForm.surname.trim() || null,
        phone: contactForm.phone.trim() || null,
        phone2: contactForm.phone2.trim() || null,
        email: contactForm.email.trim() || null,
        is_primary: !!contactForm.is_primary,
      };
      if (contactModal?.id) {
        await api.put(`admin/clients/${id}/contacts/${contactModal.id}`, payload);
      } else {
        await api.post(`admin/clients/${id}/contacts`, payload);
      }
      setContactModal(null);
      showSuccess(t('common.saved'));
      await fetchClient();
    } catch (err) {
      setContactError(err.response?.data?.message || err.response?.data?.errors?.name?.[0] || t('common.error'));
    } finally {
      setContactSaving(false);
    }
  };

  const deactivateContact = async () => {
    if (!deactivateContactId) return;
    setContactSaving(true);
    try {
      await api.delete(`admin/clients/${id}/contacts/${deactivateContactId}`);
      setDeactivateContactId(null);
      showSuccess(t('common.saved'));
      await fetchClient();
    } catch (err) {
      setSubmitError(err.response?.data?.message || t('common.error'));
    } finally {
      setContactSaving(false);
    }
  };

  const openAddressModal = (address = null) => {
    setAddressError('');
    if (address) {
      setAddressModal({ id: address.id });
      setAddressForm({
        type: address.type || 'shipping',
        label: address.label ?? '',
        street: address.street ?? '',
        city: address.city ?? '',
        province: address.province ?? '',
        postal_code: address.postal_code ?? '',
        is_primary: !!address.is_primary,
      });
    } else {
      setAddressModal({ id: null });
      setAddressForm({ ...emptyAddressForm });
    }
  };

  const saveAddress = async (e) => {
    e.preventDefault();
    setAddressError('');
    setAddressSaving(true);
    try {
      const payload = {
        type: addressForm.type,
        label: addressForm.label.trim() || null,
        street: addressForm.street.trim(),
        city: addressForm.city.trim(),
        province: addressForm.province.trim() || null,
        postal_code: addressForm.postal_code.trim(),
        is_primary: !!addressForm.is_primary,
      };
      if (addressModal?.id) {
        await api.put(`admin/clients/${id}/addresses/${addressModal.id}`, payload);
      } else {
        await api.post(`admin/clients/${id}/addresses`, payload);
      }
      setAddressModal(null);
      showSuccess(t('common.saved'));
      await fetchClient();
    } catch (err) {
      setAddressError(
        err.response?.data?.message ||
          err.response?.data?.errors?.street?.[0] ||
          err.response?.data?.errors?.postal_code?.[0] ||
          t('common.error')
      );
    } finally {
      setAddressSaving(false);
    }
  };

  const deactivateAddress = async () => {
    if (!deactivateAddressId) return;
    setAddressSaving(true);
    try {
      await api.delete(`admin/clients/${id}/addresses/${deactivateAddressId}`);
      setDeactivateAddressId(null);
      showSuccess(t('common.saved'));
      await fetchClient();
    } catch (err) {
      setSubmitError(err.response?.data?.message || t('common.error'));
    } finally {
      setAddressSaving(false);
    }
  };

  if (loadError) {
    return (
      <div className="space-y-4">
        <div className="flex justify-end">
          <Link to="/admin/clients" className="btn btn-ghost btn-sm">
            {t('common.back')}
          </Link>
        </div>
        <div className="alert alert-error">{loadError}</div>
      </div>
    );
  }

  if (!loaded || !client) {
    return (
      <div className="flex justify-center py-12">
        <span className="loading loading-spinner loading-lg" aria-hidden="true" />
      </div>
    );
  }

  const isAnonymized = typeof client.login_email === 'string' && client.login_email.endsWith('@deleted.invalid');

  return (
    <div className="space-y-6">
      {client._decryption_error && <DecryptionWarningBanner />}
      <div className="flex flex-wrap items-center justify-between gap-2">
        <PageTitle className="mb-0">{t('admin.clients.ficha')}</PageTitle>
        <div className="flex gap-2">
          <Link to="/admin/clients" className="btn btn-ghost btn-sm shrink-0">
            {t('common.back')}
          </Link>
          {client.login_email && !isAnonymized && (
            <button type="button" className="btn btn-outline btn-sm shrink-0" onClick={() => setSendEmailModalOpen(true)}>
              {t('admin.send_email.button')}
            </button>
          )}
        </div>
      </div>

      {submitError && (
        <div role="alert" className="alert alert-error text-sm">
          {submitError}
        </div>
      )}

      {isAnonymized && (
        <div role="status" className="alert alert-warning text-sm">
          {t('admin.clients.anonymized_banner')}
        </div>
      )}

      <div className="card bg-base-100 shadow border border-base-200">
        <div className="card-body">
          <h2 className="font-semibold text-lg border-b border-base-300 pb-2 mb-4">{t('admin.clients.title')}</h2>
          <form
            className="space-y-4"
            onSubmit={(e) => {
              e.preventDefault();
              setSaveConfirmOpen(true);
            }}
          >
            <label className="form-field">
              <span className="form-label">{t('admin.clients.email')} *</span>
              <input
                type="email"
                className="input input-bordered w-full"
                value={loginEmail}
                onChange={(e) => setLoginEmail(e.target.value)}
                required
                disabled={isAnonymized}
                autoComplete="off"
              />
            </label>
            <label className="form-field">
              <span className="form-label">{t('admin.clients.filter_type')} *</span>
              <select
                className="select select-bordered w-full"
                value={type}
                onChange={(e) => setType(e.target.value)}
                disabled={isAnonymized}
                required
              >
                <option value="person">{clientTypeLabel('person', t)}</option>
                <option value="company">{clientTypeLabel('company', t)}</option>
              </select>
            </label>
            <label className="form-field">
              <span className="form-label">{t('admin.clients.identification')}</span>
              <input
                type="text"
                className="input input-bordered w-full"
                value={identification}
                onChange={(e) => setIdentification(e.target.value)}
                disabled={isAnonymized}
                maxLength={20}
              />
            </label>
            <label className="label cursor-pointer justify-start gap-3">
              <input
                type="checkbox"
                className="checkbox checkbox-primary"
                checked={isActive}
                onChange={(e) => setIsActive(e.target.checked)}
                disabled={isAnonymized}
              />
              <span className="label-text">
                {t('admin.products.is_active')}
                <span className="block text-xs text-base-content/60 font-normal mt-0.5">
                  {t('admin.clients.deactivate_hint')}
                </span>
              </span>
            </label>
            {!isAnonymized && (
              <div className="flex justify-end">
                <button type="submit" className="btn btn-primary" disabled={saving}>
                  {saving ? <span className="loading loading-spinner loading-sm" /> : t('common.save')}
                </button>
              </div>
            )}
          </form>
        </div>
      </div>

      <div className="card bg-base-100 shadow border border-base-200">
        <div className="card-body p-0">
          <button
            type="button"
            className="w-full px-6 py-4 text-left font-semibold text-lg border-b border-base-300 flex items-center justify-between gap-2 cursor-pointer hover:bg-base-200/50 transition-colors rounded-t-2xl"
            onClick={() => setContactsOpen((v) => !v)}
            aria-expanded={contactsOpen}
          >
            <span>
              {t('admin.clients.contacts')} ({client.contacts?.length ?? 0})
            </span>
            <span className="shrink-0" aria-hidden="true">
              {contactsOpen ? <IconChevronDown className="h-5 w-5" /> : <IconChevronRight className="h-5 w-5" />}
            </span>
          </button>
          <div
            className="grid transition-[grid-template-rows] duration-300 ease-out"
            style={{ gridTemplateRows: contactsOpen ? '1fr' : '0fr' }}
          >
            <div className="min-h-0 overflow-hidden">
              <div className="px-6 pb-4 pt-2 space-y-3">
                {!isAnonymized && (
                  <div className="flex justify-end">
                    <button type="button" className="btn btn-sm btn-outline" onClick={() => openContactModal()}>
                      {t('profile.add_contact')}
                    </button>
                  </div>
                )}
                {!client.contacts?.length ? (
                  <p className="text-base-content/70">{t('admin.clients.no_contacts')}</p>
                ) : (
                  <div className="overflow-x-auto">
                    <table className="table table-zebra table-sm [&_th]:whitespace-nowrap [&_td]:whitespace-nowrap">
                      <thead>
                        <tr>
                          <th>{t('profile.name')}</th>
                          <th>{t('profile.surname')}</th>
                          <th>{t('profile.phone')}</th>
                          <th>{t('admin.clients.phone2')}</th>
                          <th>{t('admin.clients.email')}</th>
                          <th className="text-center">{t('admin.clients.primary')}</th>
                          <th className="text-center">{t('admin.products.is_active')}</th>
                          {!isAnonymized && <th className="text-end">{t('common.edit')}</th>}
                        </tr>
                      </thead>
                      <tbody>
                        {client.contacts.map((c) => (
                          <tr key={c.id} className={!c.is_active ? 'opacity-60' : undefined}>
                            <td>{c.name}</td>
                            <td>{c.surname}</td>
                            <td>{c.phone}</td>
                            <td>{c.phone2}</td>
                            <td>{c.email}</td>
                            <td className="text-center">{c.is_primary ? t('common.yes') : ''}</td>
                            <td className="text-center">{c.is_active ? t('common.yes') : t('common.no')}</td>
                            {!isAnonymized && (
                              <td className="text-end">
                                <div className="flex justify-end gap-1">
                                  <button
                                    type="button"
                                    className="btn btn-ghost btn-xs"
                                    onClick={() => openContactModal(c)}
                                  >
                                    {t('common.edit')}
                                  </button>
                                  {c.is_active && (
                                    <button
                                      type="button"
                                      className="btn btn-ghost btn-xs text-error"
                                      onClick={() => setDeactivateContactId(c.id)}
                                    >
                                      {t('admin.clients.deactivate')}
                                    </button>
                                  )}
                                </div>
                              </td>
                            )}
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                )}
              </div>
            </div>
          </div>
        </div>
      </div>

      <div className="card bg-base-100 shadow border border-base-200">
        <div className="card-body p-0">
          <button
            type="button"
            className="w-full px-6 py-4 text-left font-semibold text-lg border-b border-base-300 flex items-center justify-between gap-2 cursor-pointer hover:bg-base-200/50 transition-colors rounded-t-2xl"
            onClick={() => setAddressesOpen((v) => !v)}
            aria-expanded={addressesOpen}
          >
            <span>
              {t('admin.clients.addresses')} ({client.addresses?.length ?? 0})
            </span>
            <span className="shrink-0" aria-hidden="true">
              {addressesOpen ? <IconChevronDown className="h-5 w-5" /> : <IconChevronRight className="h-5 w-5" />}
            </span>
          </button>
          <div
            className="grid transition-[grid-template-rows] duration-300 ease-out"
            style={{ gridTemplateRows: addressesOpen ? '1fr' : '0fr' }}
          >
            <div className="min-h-0 overflow-hidden">
              <div className="px-6 pb-4 pt-2 space-y-3">
                {!isAnonymized && (
                  <div className="flex justify-end">
                    <button type="button" className="btn btn-sm btn-outline" onClick={() => openAddressModal()}>
                      {t('profile.add_address')}
                    </button>
                  </div>
                )}
                {!client.addresses?.length ? (
                  <p className="text-base-content/70">{t('admin.clients.no_addresses')}</p>
                ) : (
                  <div className="overflow-x-auto">
                    <table className="table table-zebra table-sm [&_th]:whitespace-nowrap [&_td]:whitespace-nowrap">
                      <thead>
                        <tr>
                          <th>{t('profile.address_type')}</th>
                          <th>{t('admin.clients.address_label')}</th>
                          <th>{t('profile.street')}</th>
                          <th>{t('profile.city')}</th>
                          <th>{t('profile.postal_code')}</th>
                          <th>{t('profile.province')}</th>
                          <th className="text-center">{t('admin.clients.primary')}</th>
                          <th className="text-center">{t('admin.products.is_active')}</th>
                          {!isAnonymized && <th className="text-end">{t('common.edit')}</th>}
                        </tr>
                      </thead>
                      <tbody>
                        {client.addresses.map((a) => (
                          <tr key={a.id} className={!a.is_active ? 'opacity-60' : undefined}>
                            <td>{addressTypeLabel(a.type, t)}</td>
                            <td>{a.label}</td>
                            <td>{a.street}</td>
                            <td>{a.city}</td>
                            <td>{a.postal_code}</td>
                            <td>{a.province}</td>
                            <td className="text-center">{a.is_primary ? t('common.yes') : ''}</td>
                            <td className="text-center">{a.is_active ? t('common.yes') : t('common.no')}</td>
                            {!isAnonymized && (
                              <td className="text-end">
                                <div className="flex justify-end gap-1">
                                  <button
                                    type="button"
                                    className="btn btn-ghost btn-xs"
                                    onClick={() => openAddressModal(a)}
                                  >
                                    {t('common.edit')}
                                  </button>
                                  {a.is_active && (
                                    <button
                                      type="button"
                                      className="btn btn-ghost btn-xs text-error"
                                      onClick={() => setDeactivateAddressId(a.id)}
                                    >
                                      {t('admin.clients.deactivate')}
                                    </button>
                                  )}
                                </div>
                              </td>
                            )}
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                )}
              </div>
            </div>
          </div>
        </div>
      </div>

      {!isAnonymized && (
        <div className="card bg-base-100 shadow border border-error/40">
          <div className="card-body gap-3">
            <h2 className="font-semibold text-lg text-error">{t('admin.clients.danger_zone')}</h2>
            <p className="text-sm text-base-content/70">{t('admin.clients.anonymize_vs_deactivate')}</p>
            <div className="flex justify-end">
              <button
                type="button"
                className="btn btn-error btn-outline"
                onClick={() => setAnonymizeConfirmOpen(true)}
              >
                {t('admin.clients.anonymize')}
              </button>
            </div>
          </div>
        </div>
      )}

      <SendEmailModal
        recipientEmail={client.login_email}
        defaultSubject={t('admin.send_email.default_subject_client')}
        isOpen={sendEmailModalOpen}
        onClose={() => setSendEmailModalOpen(false)}
      />

      {saveConfirmOpen && (
        <dialog className="modal modal-open">
          <div className="modal-box max-w-md">
            <h3 className="font-bold text-lg mb-2">{t('admin.clients.save_confirm_title')}</h3>
            <p className="text-sm text-base-content/70 mb-2">{t('admin.clients.save_confirm_body')}</p>
            {!isActive && (
              <p className="text-sm text-warning mb-2">{t('admin.clients.save_deactivate_note')}</p>
            )}
            <div className="modal-action">
              <button type="button" className="btn btn-ghost" onClick={() => setSaveConfirmOpen(false)} disabled={saving}>
                {t('common.cancel')}
              </button>
              <button type="button" className="btn btn-primary" onClick={performSave} disabled={saving}>
                {saving ? <span className="loading loading-spinner loading-sm" /> : t('common.confirm')}
              </button>
            </div>
          </div>
          <form method="dialog" className="modal-backdrop">
            <button type="button" onClick={() => setSaveConfirmOpen(false)}>
              close
            </button>
          </form>
        </dialog>
      )}

      {anonymizeConfirmOpen && (
        <dialog className="modal modal-open">
          <div className="modal-box max-w-md">
            <h3 className="font-bold text-lg mb-2 text-error">{t('admin.clients.anonymize_confirm_title')}</h3>
            <p className="text-sm text-base-content/80 mb-2">{t('admin.clients.anonymize_confirm_body')}</p>
            <p className="text-sm text-base-content/60 mb-4">{t('admin.clients.anonymize_confirm_retain')}</p>
            <div className="modal-action">
              <button
                type="button"
                className="btn btn-ghost"
                onClick={() => setAnonymizeConfirmOpen(false)}
                disabled={anonymizing}
              >
                {t('common.cancel')}
              </button>
              <button type="button" className="btn btn-error" onClick={performAnonymize} disabled={anonymizing}>
                {anonymizing ? <span className="loading loading-spinner loading-sm" /> : t('admin.clients.anonymize')}
              </button>
            </div>
          </div>
          <form method="dialog" className="modal-backdrop">
            <button type="button" onClick={() => setAnonymizeConfirmOpen(false)}>
              close
            </button>
          </form>
        </dialog>
      )}

      {contactModal !== null && (
        <dialog className="modal modal-open">
          <div className="modal-box max-w-md">
            <h3 className="font-bold text-lg mb-4">
              {contactModal.id ? t('profile.edit_contact') : t('profile.add_contact')}
            </h3>
            {contactError && <div className="alert alert-error text-sm mb-3">{contactError}</div>}
            <form className="space-y-3" onSubmit={saveContact}>
              <label className="form-field">
                <span className="form-label">{t('profile.name')} *</span>
                <input
                  className="input input-bordered w-full"
                  value={contactForm.name}
                  onChange={(e) => setContactForm((f) => ({ ...f, name: e.target.value }))}
                  required
                />
              </label>
              <label className="form-field">
                <span className="form-label">{t('profile.surname')}</span>
                <input
                  className="input input-bordered w-full"
                  value={contactForm.surname}
                  onChange={(e) => setContactForm((f) => ({ ...f, surname: e.target.value }))}
                />
              </label>
              <label className="form-field">
                <span className="form-label">{t('profile.phone')}</span>
                <input
                  className="input input-bordered w-full"
                  value={contactForm.phone}
                  onChange={(e) => setContactForm((f) => ({ ...f, phone: e.target.value }))}
                />
              </label>
              <label className="form-field">
                <span className="form-label">{t('admin.clients.phone2')}</span>
                <input
                  className="input input-bordered w-full"
                  value={contactForm.phone2}
                  onChange={(e) => setContactForm((f) => ({ ...f, phone2: e.target.value }))}
                />
              </label>
              <label className="form-field">
                <span className="form-label">{t('admin.clients.email')}</span>
                <input
                  type="email"
                  className="input input-bordered w-full"
                  value={contactForm.email}
                  onChange={(e) => setContactForm((f) => ({ ...f, email: e.target.value }))}
                />
              </label>
              <label className="label cursor-pointer justify-start gap-3">
                <input
                  type="checkbox"
                  className="checkbox checkbox-sm"
                  checked={contactForm.is_primary}
                  onChange={(e) => setContactForm((f) => ({ ...f, is_primary: e.target.checked }))}
                />
                <span className="label-text">{t('admin.clients.primary')}</span>
              </label>
              <div className="modal-action">
                <button type="button" className="btn btn-ghost" onClick={() => setContactModal(null)} disabled={contactSaving}>
                  {t('common.cancel')}
                </button>
                <button type="submit" className="btn btn-primary" disabled={contactSaving}>
                  {contactSaving ? <span className="loading loading-spinner loading-sm" /> : t('common.save')}
                </button>
              </div>
            </form>
          </div>
          <form method="dialog" className="modal-backdrop">
            <button type="button" onClick={() => setContactModal(null)}>
              close
            </button>
          </form>
        </dialog>
      )}

      {addressModal !== null && (
        <dialog className="modal modal-open">
          <div className="modal-box max-w-md">
            <h3 className="font-bold text-lg mb-4">
              {addressModal.id ? t('profile.edit_address') : t('profile.add_address')}
            </h3>
            {addressError && <div className="alert alert-error text-sm mb-3">{addressError}</div>}
            <form className="space-y-3" onSubmit={saveAddress}>
              <label className="form-field">
                <span className="form-label">{t('profile.address_type')} *</span>
                <select
                  className="select select-bordered w-full"
                  value={addressForm.type}
                  onChange={(e) => setAddressForm((f) => ({ ...f, type: e.target.value }))}
                  required
                >
                  <option value="shipping">{addressTypeLabel('shipping', t)}</option>
                  <option value="installation">{addressTypeLabel('installation', t)}</option>
                  <option value="other">{addressTypeLabel('other', t)}</option>
                </select>
              </label>
              <label className="form-field">
                <span className="form-label">{t('admin.clients.address_label')}</span>
                <input
                  className="input input-bordered w-full"
                  value={addressForm.label}
                  onChange={(e) => setAddressForm((f) => ({ ...f, label: e.target.value }))}
                />
              </label>
              <label className="form-field">
                <span className="form-label">{t('profile.street')} *</span>
                <input
                  className="input input-bordered w-full"
                  value={addressForm.street}
                  onChange={(e) => setAddressForm((f) => ({ ...f, street: e.target.value }))}
                  required
                />
              </label>
              <label className="form-field">
                <span className="form-label">{t('profile.city')} *</span>
                <input
                  className="input input-bordered w-full"
                  value={addressForm.city}
                  onChange={(e) => setAddressForm((f) => ({ ...f, city: e.target.value }))}
                  required
                />
              </label>
              <label className="form-field">
                <span className="form-label">{t('profile.postal_code')} *</span>
                <input
                  className="input input-bordered w-full"
                  value={addressForm.postal_code}
                  onChange={(e) => setAddressForm((f) => ({ ...f, postal_code: e.target.value }))}
                  required
                />
              </label>
              <label className="form-field">
                <span className="form-label">{t('profile.province')}</span>
                <input
                  className="input input-bordered w-full"
                  value={addressForm.province}
                  onChange={(e) => setAddressForm((f) => ({ ...f, province: e.target.value }))}
                />
              </label>
              <label className="label cursor-pointer justify-start gap-3">
                <input
                  type="checkbox"
                  className="checkbox checkbox-sm"
                  checked={addressForm.is_primary}
                  onChange={(e) => setAddressForm((f) => ({ ...f, is_primary: e.target.checked }))}
                />
                <span className="label-text">{t('admin.clients.primary')}</span>
              </label>
              <div className="modal-action">
                <button type="button" className="btn btn-ghost" onClick={() => setAddressModal(null)} disabled={addressSaving}>
                  {t('common.cancel')}
                </button>
                <button type="submit" className="btn btn-primary" disabled={addressSaving}>
                  {addressSaving ? <span className="loading loading-spinner loading-sm" /> : t('common.save')}
                </button>
              </div>
            </form>
          </div>
          <form method="dialog" className="modal-backdrop">
            <button type="button" onClick={() => setAddressModal(null)}>
              close
            </button>
          </form>
        </dialog>
      )}

      {deactivateContactId !== null && (
        <dialog className="modal modal-open">
          <div className="modal-box max-w-sm">
            <h3 className="font-bold text-lg mb-2">{t('admin.clients.deactivate_contact_title')}</h3>
            <p className="text-sm text-base-content/70">{t('admin.clients.deactivate_contact_body')}</p>
            <div className="modal-action">
              <button type="button" className="btn btn-ghost" onClick={() => setDeactivateContactId(null)} disabled={contactSaving}>
                {t('common.cancel')}
              </button>
              <button type="button" className="btn btn-error" onClick={deactivateContact} disabled={contactSaving}>
                {contactSaving ? <span className="loading loading-spinner loading-sm" /> : t('admin.clients.deactivate')}
              </button>
            </div>
          </div>
          <form method="dialog" className="modal-backdrop">
            <button type="button" onClick={() => setDeactivateContactId(null)}>
              close
            </button>
          </form>
        </dialog>
      )}

      {deactivateAddressId !== null && (
        <dialog className="modal modal-open">
          <div className="modal-box max-w-sm">
            <h3 className="font-bold text-lg mb-2">{t('admin.clients.deactivate_address_title')}</h3>
            <p className="text-sm text-base-content/70">{t('admin.clients.deactivate_address_body')}</p>
            <div className="modal-action">
              <button type="button" className="btn btn-ghost" onClick={() => setDeactivateAddressId(null)} disabled={addressSaving}>
                {t('common.cancel')}
              </button>
              <button type="button" className="btn btn-error" onClick={deactivateAddress} disabled={addressSaving}>
                {addressSaving ? <span className="loading loading-spinner loading-sm" /> : t('admin.clients.deactivate')}
              </button>
            </div>
          </div>
          <form method="dialog" className="modal-backdrop">
            <button type="button" onClick={() => setDeactivateAddressId(null)}>
              close
            </button>
          </form>
        </dialog>
      )}
    </div>
  );
}
