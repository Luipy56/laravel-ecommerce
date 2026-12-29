import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { Link, useLocation, useNavigate } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { api } from '../api';
import { useAuth } from '../contexts/AuthContext';
import { useCart } from '../contexts/CartContext';
import PageTitle from '../components/PageTitle';
import ConfirmModal from '../components/ConfirmModal';
import PayPalInlineButtons from '../components/payments/PayPalInlineButtons';
import { emitAppToast } from '../toastEvents';
import { scrollWindowToTopOnFormError } from '../lib/formScroll';
import { coercePostalCodeFieldValue } from '../lib/postalInput';
import { CHECKOUT_PAYMENT_METHOD_ORDER, checkoutFormSchema, parseWithZod } from '../validation';
import { openPayPalApprovalInNewTab } from '../payments/openPayPalApprovalInNewTab';
import { trackBeginCheckout, trackAddShippingInfo, trackAddPaymentInfo } from '../analytics';


function cartLineIncluded(line) {
  return line.is_included !== false;
}

function payableCartLines(cart) {
  return (cart?.lines || []).filter(cartLineIncluded);
}

const INITIAL_FORM = {
  payment_method: 'card',
  shipping_street: '',
  shipping_city: '',
  shipping_province: '',
  shipping_postal_code: '',
  shipping_note: '',
  installation_street: '',
  installation_city: '',
  installation_postal_code: '',
  installation_note: '',
};

export default function CheckoutPage() {
  const { t } = useTranslation();
  const { user, loading: authLoading } = useAuth();
  const { cart, fetchCart } = useCart();
  const navigate = useNavigate();
  const location = useLocation();
  const [loading, setLoading] = useState(false);
  const [confirmOpen, setConfirmOpen] = useState(false);
  const [form, setForm] = useState(INITIAL_FORM);
  const [activeCheckout, setActiveCheckout] = useState(null);
  const [stripeUiError, setStripeUiError] = useState('');
  const [payMethods, setPayMethods] = useState(null);
  const [payConfigLoadError, setPayConfigLoadError] = useState(false);
  const [payConfigMeta, setPayConfigMeta] = useState({
    simulated: false,
    local_checkout_needs_debug: false,
    paypal_missing_credentials: false,
    stripe_missing_credentials: false,
    revolut_missing_credentials: false,
    paypal_mode: undefined,
    checkout_demo_skip_payment_allowed: false,
  });
  const [checkoutFormError, setCheckoutFormError] = useState('');
  const [paypalApprovalFallbackUrl, setPaypalApprovalFallbackUrl] = useState(null);
  const [paypalCancelWarning, setPaypalCancelWarning] = useState('');
  /** Temporary workaround for demo: complete order without PSP when server allows (CHECKOUT_DEMO_SKIP_PAYMENT). */
  const [checkoutDemoSkipPayment, setCheckoutDemoSkipPayment] = useState(false);
  const [acceptTermsOfSale, setAcceptTermsOfSale] = useState(false);
  const paymentPanelRef = useRef(null);
  const wantsInstallation = !!cart.installation_requested;
  const installationQuoteRequired = !!(wantsInstallation && cart.installation_quote_required);
  /** Must choose a PSP method (not used when awaiting a manual installation quote only). */
  const paymentRequired = !wantsInstallation || !installationQuoteRequired;
  const allowedPaymentMethods = useMemo(() => {
    if (payMethods === null) return ['card', 'paypal', 'revolut'];
    return CHECKOUT_PAYMENT_METHOD_ORDER.filter((k) => payMethods[k]);
  }, [payMethods]);

  const checkoutSchemaOpts = {
    wantsInstallation,
    installationQuoteRequired,
    checkoutDemoSkipPayment:
      !!payConfigMeta.checkout_demo_skip_payment_allowed && checkoutDemoSkipPayment,
    allowedPaymentMethods,
  };

  useEffect(() => {
    api
      .get('payments/config')
      .then((r) => {
        const d = r.data.data;
        setPayConfigLoadError(false);
        if (r.data.success && d?.methods) {
          setPayMethods(d.methods);
          setPayConfigMeta({
            simulated: !!d.simulated,
            local_checkout_needs_debug: !!d.local_checkout_needs_debug,
            paypal_missing_credentials: !!d.paypal_missing_credentials,
            stripe_missing_credentials: !!d.stripe_missing_credentials,
            revolut_missing_credentials: !!d.revolut_missing_credentials,
            paypal_mode: d.paypal_mode === 'live' ? 'live' : d.paypal_mode === 'sandbox' ? 'sandbox' : undefined,
            checkout_demo_skip_payment_allowed: !!d.checkout_demo_skip_payment_allowed,
          });
        } else {
          setPayMethods({ card: false, paypal: false, revolut: false });
          setPayConfigMeta({
            simulated: false,
            local_checkout_needs_debug: false,
            paypal_missing_credentials: false,
            stripe_missing_credentials: false,
            revolut_missing_credentials: false,
            paypal_mode: undefined,
            checkout_demo_skip_payment_allowed: false,
          });
        }
      })
      .catch(() => {
        setPayConfigLoadError(true);
        setPayMethods({ card: false, paypal: false, revolut: false });
        setPayConfigMeta({
          simulated: false,
          local_checkout_needs_debug: false,
          paypal_missing_credentials: false,
          stripe_missing_credentials: false,
          revolut_missing_credentials: false,
          paypal_mode: undefined,
          checkout_demo_skip_payment_allowed: false,
        });
      });
  }, []);

  useEffect(() => {
    if (payMethods === null || !paymentRequired) return;
    setForm((f) => {
      if (payMethods[f.payment_method]) return f;
      const first = CHECKOUT_PAYMENT_METHOD_ORDER.find((k) => payMethods[k]);
      return first ? { ...f, payment_method: first } : f;
    });
  }, [payMethods, paymentRequired]);

  useEffect(() => {
    if (!payConfigMeta.checkout_demo_skip_payment_allowed) {
      setCheckoutDemoSkipPayment(false);
    }
  }, [payConfigMeta.checkout_demo_skip_payment_allowed]);

  useEffect(() => {
    if (!user) return;
    api.get('profile').then(({ data }) => {
      if (data.success && data.data?.address) {
        const addr = data.data.address;
        setForm((f) => ({
          ...f,
          shipping_street: addr.street ?? '',
          shipping_city: addr.city ?? '',
          shipping_province: addr.province ?? '',
          shipping_postal_code: addr.postal_code ?? '',
          installation_street: addr.street ?? '',
          installation_city: addr.city ?? '',
          installation_postal_code: addr.postal_code ?? '',
        }));
      }
    });
  }, [user?.id]);

  useEffect(() => {
    if (activeCheckout) {
      paymentPanelRef.current?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }, [activeCheckout]);

  /** Stripe / PayPal return URLs point here when checkout was deferred (kind=cart until paid). */
  useEffect(() => {
    if (!user) return;
    const sp = new URLSearchParams(location.search);
    const payment = sp.get('payment');
    const sessionId = sp.get('session_id');
    const revolutPaymentId = sp.get('revolut_payment');
    const revolutOrderId = sp.get('revolut_order');
    if (payment == null && !sessionId && !revolutPaymentId && !revolutOrderId) return;

    let cancelled = false;

    (async () => {
      if (payment === 'ko') {
        try {
          await api.post('cart/cancel-pending-checkout');
        } catch {
          // non-fatal; cart may already be clean
        }
        emitAppToast(t('shop.order.payment_return_ko'), 'warning');
        await fetchCart();
        if (!cancelled) navigate('/checkout', { replace: true });
        return;
      }
      if (payment === 'ok' && sessionId) {
        try {
          const { data } = await api.post('payments/stripe/checkout/confirm', { session_id: sessionId });
          if (!cancelled && data.success && data.data?.has_payment) {
            emitAppToast(t('shop.order.stripe_confirm_ok'), 'success');
            const oid = data.data?.order?.id;
            if (oid) {
              navigate(`/orders/${oid}`, { replace: true });
              return;
            }
          } else if (!cancelled && data?.message) {
            emitAppToast(data.message, 'warning');
          }
        } catch (err) {
          if (!cancelled) {
            emitAppToast(err.response?.data?.message || t('common.error'), 'error');
          }
        }
        if (!cancelled) {
          await fetchCart();
          navigate('/checkout', { replace: true });
        }
        return;
      }
      if (payment === 'ok' && (revolutPaymentId || revolutOrderId)) {
        try {
          const body = {};
          if (revolutPaymentId) body.revolut_payment = Number(revolutPaymentId);
          if (revolutOrderId) body.revolut_order = revolutOrderId;
          const { data } = await api.post('payments/revolut/checkout/confirm', body);
          if (!cancelled && data.success && data.data?.has_payment) {
            emitAppToast(t('shop.order.stripe_confirm_ok'), 'success');
            const oid = data.data?.order?.id;
            if (oid) {
              navigate(`/orders/${oid}`, { replace: true });
              return;
            }
          } else if (!cancelled && data?.message) {
            emitAppToast(data.message, 'warning');
          }
        } catch (err) {
          if (!cancelled) {
            emitAppToast(err.response?.data?.message || t('common.error'), 'error');
          }
        }
        if (!cancelled) {
          await fetchCart();
          navigate('/checkout', { replace: true });
        }
        return;
      }
      if (payment === 'paypal_return') {
        const paypalOrderId = sp.get('token');
        if (paypalOrderId) {
          try {
            const cartRes = await api.get('cart');
            const pendingPayment = cartRes.data?.data?.payments?.find(
              (p) => p.gateway === 'paypal' && p.gateway_reference === paypalOrderId,
            );
            if (pendingPayment && !cancelled) {
              const captureRes = await api.post('payments/paypal/capture', {
                paypal_order_id: paypalOrderId,
                payment_id: pendingPayment.id,
              });
              if (!cancelled && captureRes.data?.success) {
                emitAppToast(t('shop.order.stripe_confirm_ok'), 'success');
                const oid = cartRes.data?.data?.id;
                if (oid) navigate(`/orders/${oid}`, { replace: true });
                return;
              }
            }
          } catch {
            // non-fatal
          }
        }
        if (!cancelled) {
          await fetchCart();
          navigate('/checkout', { replace: true });
        }
      }
    })();

    return () => {
      cancelled = true;
    };
  }, [user, location.search, navigate, fetchCart, t]);

  const handleChange = (e) => {
    const { name, value } = e.target;
    setCheckoutFormError('');
    setForm((f) => ({ ...f, [name]: coercePostalCodeFieldValue(name, value) }));
  };

  const doCheckout = useCallback(async () => {
    setConfirmOpen(false);
    setLoading(true);
    setActiveCheckout(null);
    setPaypalApprovalFallbackUrl(null);
    setPaypalCancelWarning('');
    setStripeUiError('');
    try {
      const toValidate = installationQuoteRequired ? { ...form, payment_method: null } : form;
      const parsed = parseWithZod(checkoutFormSchema(checkoutSchemaOpts), toValidate, t);
      if (!parsed.ok) {
        emitAppToast(parsed.firstError, 'error');
        setCheckoutFormError(parsed.firstError);
        scrollWindowToTopOnFormError();
        return;
      }
      const payload = installationQuoteRequired ? { ...parsed.data, payment_method: null } : { ...parsed.data };
      payload.accept_terms_of_sale = true;
      if (
        paymentRequired &&
        checkoutDemoSkipPayment &&
        payConfigMeta.checkout_demo_skip_payment_allowed
      ) {
        payload.checkout_demo_skip_payment = true;
        delete payload.payment_method;
      }
      const cartItems = payableCartLines(cart).map((l) => ({
        product_id: l.product_id ?? l.product?.id,
        pack_id: l.pack_id ?? l.pack?.id,
        product_name: l.product?.name,
        pack_name: l.pack?.name,
        unit_price: l.unit_price ?? l.product?.price ?? l.pack?.price,
        quantity: l.quantity,
      }));
      const ship = Number(cart.shipping_flat_eur ?? 9);
      const installFee =
        wantsInstallation && cart.installation_fee_eur != null ? Number(cart.installation_fee_eur) : 0;
      const checkoutValue = Number(cart.total) + ship + installFee;
      trackAddShippingInfo(cartItems, checkoutValue);
      if (payload.payment_method) {
        trackAddPaymentInfo(cartItems, checkoutValue, payload.payment_method);
      }
      const { data } = await api.post('orders/checkout', payload);
      if (!data.success) return;

      await fetchCart();
      const d = data.data;

      if (d.awaiting_installation_quote) {
        navigate('/orders/' + d.id);
        return;
      }

      if (d.payment_error) {
        if (d.checkout_deferred) {
          emitAppToast(String(d.payment_error), 'error');
          await fetchCart();
          return;
        }
        navigate('/orders/' + d.id, { state: { paymentErrorFromCheckout: d.payment_error } });
        return;
      }

      if (d.has_payment) {
        navigate('/orders/' + d.id);
        return;
      }

      const c = d.payment_checkout;
      if ((c?.gateway === 'stripe' || c?.gateway === 'revolut') && c.checkout_url) {
        window.location.href = c.checkout_url;
        return;
      }
      if (c?.gateway === 'paypal' && c.client_id && c.paypal_order_id && c.payment_id) {
        setActiveCheckout({
          orderId: d.id,
          paypal: {
            client_id: c.client_id,
            paypal_order_id: c.paypal_order_id,
            payment_id: c.payment_id,
            paypal_mode: c.paypal_mode === 'live' ? 'live' : 'sandbox',
          },
        });
        return;
      }
      if (c?.gateway === 'paypal' && c.approval_url) {
        const opened = openPayPalApprovalInNewTab(c.approval_url);
        if (!opened) setPaypalApprovalFallbackUrl(c.approval_url);
        if (d.checkout_deferred) {
          emitAppToast(t('shop.order.paypal_window_hint'), 'info');
        } else {
          navigate('/orders/' + d.id, { state: { paypalHostedWindow: true } });
        }
        return;
      }

      if (!d.checkout_deferred) {
        navigate('/orders/' + d.id);
      }
    } catch (err) {
      const d = err.response?.data;
      const msg =
        d?.code === 'payment_method_not_configured'
          ? t('shop.payment.method_unavailable')
          : d?.message || t('common.error');
      emitAppToast(msg, 'error');
      scrollWindowToTopOnFormError();
    } finally {
      setLoading(false);
    }
  }, [
    form,
    navigate,
    fetchCart,
    wantsInstallation,
    installationQuoteRequired,
    paymentRequired,
    checkoutDemoSkipPayment,
    payConfigMeta.checkout_demo_skip_payment_allowed,
    allowedPaymentMethods,
    wantsInstallation,
    installationQuoteRequired,
    t,
    cart,
  ]);

  useEffect(() => {
    const includedLines = payableCartLines(cart);
    if (!includedLines.length) return;
    const ship = Number(cart.shipping_flat_eur ?? 9);
    const installFee =
      wantsInstallation && cart.installation_fee_eur != null ? Number(cart.installation_fee_eur) : 0;
    trackBeginCheckout(
      includedLines.map((l) => ({
        product_id: l.product_id ?? l.product?.id,
        pack_id: l.pack_id ?? l.pack?.id,
        product_name: l.product?.name,
        pack_name: l.pack?.name,
        unit_price: l.unit_price ?? l.product?.price ?? l.pack?.price,
        quantity: l.quantity,
      })),
      Number(cart.total) + ship + installFee,
    );
  }, [cart.lines, cart.total, cart.shipping_flat_eur, cart.installation_fee_eur, wantsInstallation]);

  const handleSubmit = (e) => {
    e.preventDefault();
    setCheckoutFormError('');
    if (!acceptTermsOfSale) {
      setCheckoutFormError(t('gdpr.accept_terms_of_sale'));
      scrollWindowToTopOnFormError();
      return;
    }
    const toValidate = installationQuoteRequired ? { ...form, payment_method: null } : form;
    const parsed = parseWithZod(checkoutFormSchema(checkoutSchemaOpts), toValidate, t);
    if (!parsed.ok) {
      setCheckoutFormError(parsed.firstError);
      scrollWindowToTopOnFormError();
      return;
    }
    setConfirmOpen(true);
  };

  if (authLoading) {
    return (
      <div className="flex justify-center py-12">
        <span className="loading loading-spinner loading-lg" />
      </div>
    );
  }
  if (!user) {
    return (
      <div className="text-center py-8">
        <p className="mb-4">{t('shop.checkout.requires_login')}</p>
        <Link to="/login" className="btn btn-primary">{t('auth.login')}</Link>
      </div>
    );
  }

  const payMethodsReady = payMethods !== null;
  const anyPaymentMethod = payMethodsReady && Object.values(payMethods).some(Boolean);
  const shipFlat = Number(cart.shipping_flat_eur ?? 9);
  const installationFeeAmount =
    wantsInstallation && cart.installation_fee_eur != null ? Number(cart.installation_fee_eur) : 0;
  const grandTotalCheckout = Number(cart.total) + shipFlat + installationFeeAmount;

  if (!payableCartLines(cart).length && !activeCheckout) {
    return (
      <div className="text-center py-8">
        <p className="mb-4">{cart.lines?.length ? t('shop.cart.none_included') : t('shop.cart.empty')}</p>
        <Link to="/cart" className="btn btn-primary">{t('shop.cart')}</Link>
      </div>
    );
  }

  return (
    <div className="mx-auto w-full min-w-0 max-w-2xl">
      <PageTitle>{t('shop.checkout')}</PageTitle>
      <ConfirmModal
        open={confirmOpen}
        onClose={() => setConfirmOpen(false)}
        onConfirm={doCheckout}
        title={t('shop.checkout')}
        message={t('checkout.confirm_message')}
        loading={loading}
      />
      <form onSubmit={handleSubmit} className="card bg-base-100 shadow min-w-0">
        <div className="card-body space-y-5">
          {checkoutFormError ? (
            <div role="alert" className="alert alert-error text-sm">
              {checkoutFormError}
            </div>
          ) : null}
          {paypalApprovalFallbackUrl ? (
            <div role="status" className="alert alert-warning text-sm">
              <p className="m-0">{t('shop.payment.paypal_popup_blocked')}</p>
              <a
                href={paypalApprovalFallbackUrl}
                target="_blank"
                rel="noopener noreferrer"
                className="link link-primary font-medium"
              >
                {t('shop.payment.paypal_open_link')}
              </a>
            </div>
          ) : null}
          <h2 className="font-semibold text-base-content">{t('checkout.shipping_address')}</h2>
          <label className="form-field w-full">
            <span className="form-label">{t('checkout.street')}</span>
            <input name="shipping_street" className="input input-bordered w-full" value={form.shipping_street} onChange={handleChange} required />
          </label>
          <label className="form-field w-full">
            <span className="form-label">{t('profile.city')}</span>
            <input name="shipping_city" className="input input-bordered w-full" value={form.shipping_city} onChange={handleChange} required />
          </label>
          <label className="form-field w-full">
            <span className="form-label">{t('profile.postal_code')} *</span>
            <input name="shipping_postal_code" inputMode="numeric" autoComplete="postal-code" pattern="[0-9]*" className="input input-bordered w-full" value={form.shipping_postal_code} onChange={handleChange} required />
          </label>
          <label className="form-field w-full">
            <span className="form-label">{t('checkout.note')}</span>
            <textarea name="shipping_note" className="textarea textarea-bordered w-full" rows={2} value={form.shipping_note} onChange={handleChange} />
          </label>

          {wantsInstallation && (
            <>
              <h2 className="font-semibold text-base-content mt-6">{t('checkout.installation_address')}</h2>
              <label className="form-field w-full">
                <span className="form-label">{t('checkout.street')}</span>
                <input name="installation_street" className="input input-bordered w-full" value={form.installation_street} onChange={handleChange} required />
              </label>
              <label className="form-field w-full">
                <span className="form-label">{t('profile.city')}</span>
                <input name="installation_city" className="input input-bordered w-full" value={form.installation_city} onChange={handleChange} required />
              </label>
              <label className="form-field w-full">
                <span className="form-label">{t('profile.postal_code')} *</span>
                <input name="installation_postal_code" inputMode="numeric" autoComplete="postal-code" pattern="[0-9]*" className="input input-bordered w-full" value={form.installation_postal_code} onChange={handleChange} required />
              </label>
              <label className="form-field w-full">
                <span className="form-label">{t('checkout.note')}</span>
                <textarea name="installation_note" className="textarea textarea-bordered w-full" rows={2} value={form.installation_note} onChange={handleChange} />
              </label>
              {installationQuoteRequired ? (
                <div className="space-y-2 border-l-2 border-base-300 pl-3">
                  <p className="m-0 text-sm text-base-content/70">{t('checkout.payment_after_quote')}</p>
                  <p className="m-0 text-sm text-base-content/70">{t('checkout.installation_custom_quote_notice')}</p>
                </div>
              ) : (
                <p className="m-0 text-sm text-base-content/70 border-l-2 border-base-300 pl-3">
                  {t('checkout.installation_tier_notice')}
                </p>
              )}
            </>
          )}

          {paymentRequired && (
            <>
              <h2 className="font-semibold text-base-content mt-6">{t('checkout.payment')}</h2>
              {payConfigMeta.checkout_demo_skip_payment_allowed ? (
                <label className="label cursor-pointer justify-start gap-3 w-fit max-w-full py-0">
                  {/* Temporary workaround for demo environments — gated by CHECKOUT_DEMO_SKIP_PAYMENT on the server. */}
                  <input
                    type="checkbox"
                    name="checkout_demo_skip_payment"
                    className="checkbox checkbox-sm shrink-0"
                    checked={checkoutDemoSkipPayment}
                    onChange={(e) => {
                      setCheckoutFormError('');
                      setCheckoutDemoSkipPayment(e.target.checked);
                    }}
                  />
                  <span className="label-text text-start">{t('checkout.checkout_demo_skip_payment')}</span>
                </label>
              ) : null}
              {!checkoutDemoSkipPayment && (
                <>
                  {payMethodsReady && payConfigMeta.simulated && anyPaymentMethod && (
                    <p className="m-0 text-xs text-base-content/60">{t('checkout.payment.simulated_mode_notice')}</p>
                  )}
                  {payMethodsReady && payConfigLoadError && (
                    <div role="alert" className="alert alert-warning text-sm">
                      <p className="m-0">{t('checkout.payment.config_load_error')}</p>
                    </div>
                  )}
                  {payMethodsReady && !payConfigLoadError && !anyPaymentMethod && (
                    <div role="alert" className="alert alert-warning text-sm space-y-2">
                      <p className="m-0">{t('checkout.payment.no_methods')}</p>
                      {payConfigMeta.local_checkout_needs_debug ? (
                        <p className="m-0 text-base-content/90">{t('checkout.payment.local_debug_hint')}</p>
                      ) : null}
                    </div>
                  )}
                  {payMethodsReady && !payConfigLoadError && payConfigMeta.paypal_missing_credentials && (
                    <p className="m-0 text-xs text-base-content/60">{t('checkout.payment.paypal_missing_credentials_hint')}</p>
                  )}
                  {payMethodsReady && !payConfigLoadError && payConfigMeta.stripe_missing_credentials && (
                    <p className="m-0 text-xs text-base-content/60">{t('checkout.payment.stripe_missing_credentials_hint')}</p>
                  )}
                  {payMethodsReady && !payConfigLoadError && payConfigMeta.revolut_missing_credentials && (
                    <p className="m-0 text-xs text-base-content/60">{t('checkout.payment.revolut_missing_credentials_hint')}</p>
                  )}
                  <label className="form-field w-full">
                    <span className="form-label">{t('checkout.payment_method')}</span>
                    <select
                      name="payment_method"
                      className="select select-bordered w-full"
                      value={payMethodsReady ? form.payment_method : ''}
                      onChange={handleChange}
                      disabled={!payMethodsReady || (payMethodsReady && !anyPaymentMethod) || payConfigLoadError}
                    >
                      {!payMethodsReady ? (
                        <option value="">{t('common.loading')}</option>
                      ) : (
                        CHECKOUT_PAYMENT_METHOD_ORDER.filter((value) => payMethods[value])
                          .map((value) => (
                            <option key={value} value={value}>
                              {t(`checkout.payment.${value}`)}
                            </option>
                          ))
                      )}
                    </select>
                  </label>
                </>
              )}
            </>
          )}

          <div className="flex flex-wrap items-end justify-between gap-4 mt-4">
            <div className="flex flex-col gap-3">
              <label className="flex items-start gap-2 cursor-pointer">
                <input
                  type="checkbox"
                  className="checkbox checkbox-primary shrink-0 mt-0.5"
                  checked={acceptTermsOfSale}
                  onChange={(e) => setAcceptTermsOfSale(e.target.checked)}
                  required
                />
                <span className="text-sm">
                  {t('gdpr.accept_terms_of_sale_prefix')}{' '}
                  <Link to="/terms" className="link link-primary">
                    {t('footer.terms')}
                  </Link>
                </span>
              </label>
              <p className="m-0 text-sm text-base-content/70">
                {t('gdpr.checkout_privacy_reminder_prefix')}{' '}
                <Link to="/privacy-policy" className="link link-primary">
                  {t('footer.privacy_policy')}
                </Link>
                .
              </p>
            </div>
            <div className="text-sm space-y-1">
              <p className="m-0 text-base-content/80">
                <span className="font-medium text-base-content">{t('shop.subtotal')}:</span>{' '}
                <span className="tabular-nums">{Number(cart.total).toFixed(2)} €</span>
              </p>
              <p className="m-0 text-base-content/80">
                <span className="font-medium text-base-content">{t('shop.shipping_flat')}:</span>{' '}
                <span className="tabular-nums">{shipFlat.toFixed(2)} €</span>
              </p>
              {installationFeeAmount > 0 ? (
                <p className="m-0 text-base-content/80">
                  <span className="font-medium text-base-content">{t('shop.order.installation_fee')}:</span>{' '}
                  <span className="tabular-nums">{installationFeeAmount.toFixed(2)} €</span>
                </p>
              ) : null}
              <p className="m-0 text-lg font-bold text-primary">
                <span className="font-semibold text-base-content">
                  {installationFeeAmount > 0 ? t('checkout.total_due_estimate') : t('shop.total_with_shipping')}
                  :
                </span>{' '}
                <span className="tabular-nums">
                  {(installationFeeAmount > 0 ? grandTotalCheckout : Number(cart.total_with_shipping ?? cart.total + shipFlat)).toFixed(2)} €
                </span>
              </p>
            </div>
            <button
              type="submit"
              className="btn btn-brand-gradient shrink-0"
              disabled={
                loading ||
                !acceptTermsOfSale ||
                !!activeCheckout?.paypal ||
                (paymentRequired &&
                  !(checkoutDemoSkipPayment && payConfigMeta.checkout_demo_skip_payment_allowed) &&
                  (!payMethodsReady || !anyPaymentMethod || payConfigLoadError))
              }
            >
              {loading ? t('common.loading') : t('shop.checkout')}
            </button>
          </div>
        </div>
      </form>

      {activeCheckout?.paypal && (
        <div ref={paymentPanelRef} className="card bg-base-100 shadow border border-base-300 mt-6">
          <div className="card-body space-y-3">
            <h2 className="card-title text-base">{t('checkout.payment.complete_paypal')}</h2>
            <p className="text-sm text-base-content/70">{t('checkout.payment.paypal_help')}</p>
            <PayPalInlineButtons
              clientId={activeCheckout.paypal.client_id}
              paypalOrderId={activeCheckout.paypal.paypal_order_id}
              paymentId={activeCheckout.paypal.payment_id}
              paypalMode={activeCheckout.paypal.paypal_mode ?? payConfigMeta.paypal_mode}
              onSuccess={() => navigate(`/orders/${activeCheckout.orderId}`)}
              onError={(msg) => setStripeUiError(msg)}
              onCancel={() => {
                const msg = t('shop.payment.paypal_not_completed');
                setPaypalCancelWarning(msg);
                setStripeUiError('');
                emitAppToast(msg, 'warning');
              }}
            />
            {paypalCancelWarning ? (
              <div role="status" className="alert alert-warning text-sm mt-2">
                {paypalCancelWarning}
              </div>
            ) : null}
            {stripeUiError ? <div role="alert" className="alert alert-error text-sm mt-2">{stripeUiError}</div> : null}
            <div className="flex flex-wrap gap-2 pt-2">
              <Link to={`/orders/${activeCheckout.orderId}`} className="btn btn-ghost btn-sm">
                {t('checkout.payment.view_order')}
              </Link>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
