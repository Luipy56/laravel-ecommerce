import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { useCart } from '../contexts/CartContext';
import PageTitle from '../components/PageTitle';
import KeyColorSelect from '../components/KeyColorSelect';
import DoorHandPicker, { PackDoorHandPickers } from '../components/DoorHandPicker';
import { trackViewCart } from '../analytics';
import { IconWrench } from '../components/icons';
import './CartPage.scss';

function lineInvolvesKeys(line) {
  return !!line.product?.contains_keys || !!line.pack?.contains_keys;
}

function lineRequiresDoorHand(line) {
  return !!line.product?.requires_door_hand || !!line.pack?.requires_door_hand;
}

function lineQtyLocked(line) {
  return lineRequiresDoorHand(line);
}

function lineKeyColors(line) {
  if (line.product?.contains_keys) return line.product.key_colors ?? [];
  if (line.pack?.contains_keys) return line.pack.key_colors ?? [];
  return [];
}

function cartLineIncluded(line) {
  return line.is_included !== false;
}

function lineCanChooseKeysAllSame(line) {
  return !!line.pack?.contains_keys;
}

function lineCanHaveExtraKeys(line) {
  return !!line.product?.is_extra_keys_available;
}

function CartLine({ line, updateLine, removeLine, showExtraKeysColumn, showKeyColorColumn, showKeysAllSameColumn, showDoorHandColumn, t }) {
  const isProduct = !!line.product;
  const isPack = !!line.pack;
  const packContainsKeys = !!line.pack?.contains_keys;
  const canChooseKeysDifferent = isPack && packContainsKeys;
  const keysAllSame = !!line.keys_all_same;
  const name = line.product?.name ?? line.pack?.name;
  const imageUrl = line.product?.image_url ?? line.pack?.image_url ?? '/images/dummy.jpg';
  const isIncluded = line.is_included !== false;
  const isExtraKeysAvailable = !!line.product?.is_extra_keys_available;
  const involvesKeys = lineInvolvesKeys(line);
  const keyColors = lineKeyColors(line);
  const extraKeyUnitPrice = line.product?.extra_key_unit_price ?? null;
  const extraKeysQty = line.extra_keys_qty ?? 0;
  const features = line.product?.features ?? [];
  const qtyLocked = lineQtyLocked(line);
  const needsDoorHand = lineRequiresDoorHand(line);
  const packComponents = line.pack?.door_hand_components ?? [];

  const handleIncludeChange = () => {
    updateLine(line.id, { quantity: line.quantity, included: !isIncluded });
  };

  const handleQuantityChange = (e) => {
    if (qtyLocked) return;
    const v = parseInt(e.target.value, 10);
    if (!Number.isNaN(v)) updateLine(line.id, Math.max(0, Math.min(99, v)));
  };

  const handleDoorHandChange = (hand) => {
    updateLine(line.id, { quantity: line.quantity, door_hand: hand });
  };

  const handlePackDoorHandsChange = (hands) => {
    updateLine(line.id, {
      quantity: line.quantity,
      pack_door_hands: Object.entries(hands).map(([product_id, door_hand]) => ({
        product_id: Number(product_id),
        door_hand,
      })),
    });
  };

  const handleExtraKeysChange = (e) => {
    const v = parseInt(e.target.value, 10);
    if (!Number.isNaN(v)) {
      updateLine(line.id, {
        quantity: line.quantity,
        extra_keys_qty: Math.max(0, Math.min(99, v)),
      });
    }
  };

  const handleKeysAllDifferentChange = () => {
    if (!canChooseKeysDifferent) return;
    updateLine(line.id, { quantity: line.quantity, keys_all_same: !keysAllSame });
  };

  const handleKeyColorChange = (keyColorId) => {
    updateLine(line.id, { quantity: line.quantity, key_color_id: keyColorId });
  };

  const detailUrl = isProduct ? `/products/${line.product.id}` : `/packs/${line.pack.id}`;

  return (
    <tr className={isIncluded ? '' : 'opacity-60 saturate-0'}>
      <td className="align-middle text-center">
        <input
          type="checkbox"
          className="checkbox checkbox-sm checkbox-primary"
          checked={isIncluded}
          onChange={handleIncludeChange}
          aria-label={t('shop.cart.include')}
        />
      </td>
      <td className="align-middle max-w-[9rem] sm:max-w-none">
        <div className="flex items-center gap-3">
          <Link
            to={detailUrl}
            className="flex items-center gap-3 no-underline text-base-content hover:text-primary transition-colors min-w-0"
          >
            <figure className="mask mask-squircle w-16 h-16 shrink-0 bg-base-300 flex items-center justify-center overflow-hidden">
              <img
                src={imageUrl}
                alt={name ? t('shop.cart.line_image_alt', { name }) : ''}
                className="w-full h-full object-cover"
              />
            </figure>
            <div className="min-w-0">
              <p className="font-medium overflow-hidden text-ellipsis whitespace-nowrap sm:whitespace-normal sm:overflow-visible">{name}</p>
              {features.length > 0 && (
                <p className="text-sm text-base-content/70 mt-0.5 hidden sm:block">
                  {features.map((f) => `${f.name}: ${f.value}`).join(' · ')}
                </p>
              )}
            </div>
          </Link>
        </div>
      </td>
      <td className="text-center align-middle whitespace-nowrap">{Number(line.unit_price).toFixed(2)} €</td>
      <td className="align-middle">
        <div className="flex justify-center">
          {qtyLocked ? (
            <span className="tabular-nums text-sm font-medium">{line.quantity}</span>
          ) : (
            <input
              type="number"
              min={1}
              max={99}
              value={line.quantity}
              onChange={handleQuantityChange}
              className="input input-bordered input-sm w-16 text-center"
            />
          )}
        </div>
      </td>
      {showDoorHandColumn ? (
        <td className="align-middle">
          {needsDoorHand && line.product?.requires_door_hand ? (
            <DoorHandPicker compact value={line.door_hand ?? null} onChange={handleDoorHandChange} />
          ) : null}
          {needsDoorHand && packComponents.length > 0 ? (
            <PackDoorHandPickers
              components={packComponents}
              value={Object.fromEntries(
                Object.entries(line.pack_door_hands ?? {}).map(([k, v]) => [Number(k), v]),
              )}
              onChange={handlePackDoorHandsChange}
            />
          ) : null}
        </td>
      ) : null}
      {showExtraKeysColumn ? (
        <td className="relative align-middle text-center">
          {isExtraKeysAvailable ? (
            <div className="absolute inset-0 flex items-center justify-center px-1 py-1">
              {/* Inner box height = input only (price is position:absolute) so vertical centering anchors on the input */}
              <div className="relative inline-block shrink-0">
                <input
                  type="number"
                  min={0}
                  max={99}
                  value={extraKeysQty}
                  onChange={handleExtraKeysChange}
                  className="input input-bordered input-sm w-16 text-center block"
                  aria-label={t('shop.cart.extra_keys')}
                />
                {extraKeyUnitPrice != null && (
                  <span className="absolute left-1/2 top-full z-10 mt-0.5 -translate-x-1/2 whitespace-nowrap text-xs text-base-content/70">
                    {Number(extraKeyUnitPrice).toFixed(2)} €/u
                  </span>
                )}
              </div>
            </div>
          ) : null}
        </td>
      ) : null}
      {showKeyColorColumn ? (
        <td className="align-middle">
          {involvesKeys && keyColors.length > 0 ? (
            <KeyColorSelect
              colors={keyColors}
              value={line.key_color_id ?? null}
              onChange={handleKeyColorChange}
              name={`cart-line-${line.id}-key-color`}
            />
          ) : null}
        </td>
      ) : null}
      {showKeysAllSameColumn ? (
        <td className="align-middle text-center">
          {canChooseKeysDifferent ? (
            <input
              type="checkbox"
              className="checkbox checkbox-sm checkbox-primary"
              checked={keysAllSame}
              onChange={handleKeysAllDifferentChange}
              aria-label={t('shop.cart.keys_all_same')}
            />
          ) : null}
        </td>
      ) : null}
      <td className="text-right font-medium align-middle whitespace-nowrap">{Number(line.line_total).toFixed(2)} €</td>
      <td className="align-middle text-center">
        <button
          type="button"
          className="btn btn-ghost btn-sm btn-circle"
          onClick={() => removeLine(line.id)}
          aria-label={t('common.delete')}
        >
          ✕
        </button>
      </td>
    </tr>
  );
}

/** Stacked layout for viewports below `md` — avoids wide table horizontal scroll. */
function CartLineMobile({ line, updateLine, removeLine, showExtraKeysColumn, showKeyColorColumn, showKeysAllSameColumn, showDoorHandColumn, t }) {
  const isProduct = !!line.product;
  const isPack = !!line.pack;
  const packContainsKeys = !!line.pack?.contains_keys;
  const canChooseKeysDifferent = isPack && packContainsKeys;
  const keysAllSame = !!line.keys_all_same;
  const name = line.product?.name ?? line.pack?.name;
  const imageUrl = line.product?.image_url ?? line.pack?.image_url ?? '/images/dummy.jpg';
  const isIncluded = line.is_included !== false;
  const isExtraKeysAvailable = !!line.product?.is_extra_keys_available;
  const involvesKeys = lineInvolvesKeys(line);
  const keyColors = lineKeyColors(line);
  const extraKeyUnitPrice = line.product?.extra_key_unit_price ?? null;
  const extraKeysQty = line.extra_keys_qty ?? 0;
  const features = line.product?.features ?? [];
  const qtyLocked = lineQtyLocked(line);
  const needsDoorHand = lineRequiresDoorHand(line);
  const packComponents = line.pack?.door_hand_components ?? [];

  const handleIncludeChange = () => {
    updateLine(line.id, { quantity: line.quantity, included: !isIncluded });
  };

  const handleQuantityChange = (e) => {
    if (qtyLocked) return;
    const v = parseInt(e.target.value, 10);
    if (!Number.isNaN(v)) updateLine(line.id, Math.max(0, Math.min(99, v)));
  };

  const handleDoorHandChange = (hand) => {
    updateLine(line.id, { quantity: line.quantity, door_hand: hand });
  };

  const handlePackDoorHandsChange = (hands) => {
    updateLine(line.id, {
      quantity: line.quantity,
      pack_door_hands: Object.entries(hands).map(([product_id, door_hand]) => ({
        product_id: Number(product_id),
        door_hand,
      })),
    });
  };

  const handleExtraKeysChange = (e) => {
    const v = parseInt(e.target.value, 10);
    if (!Number.isNaN(v)) {
      updateLine(line.id, {
        quantity: line.quantity,
        extra_keys_qty: Math.max(0, Math.min(99, v)),
      });
    }
  };

  const handleKeysAllDifferentChange = () => {
    if (!canChooseKeysDifferent) return;
    updateLine(line.id, { quantity: line.quantity, keys_all_same: !keysAllSame });
  };

  const handleKeyColorChange = (keyColorId) => {
    updateLine(line.id, { quantity: line.quantity, key_color_id: keyColorId });
  };

  const detailUrl = isProduct ? `/products/${line.product.id}` : `/packs/${line.pack.id}`;

  return (
    <div
      className={`border-b border-base-300 p-4 last:border-b-0${isIncluded ? '' : ' opacity-60 saturate-0'}`}
    >
      <div className="mb-3 flex items-start justify-between gap-2">
        <label className="flex cursor-pointer items-center gap-2">
          <input
            type="checkbox"
            className="checkbox checkbox-sm checkbox-primary"
            checked={isIncluded}
            onChange={handleIncludeChange}
            aria-label={t('shop.cart.include')}
          />
          <span className="text-sm text-base-content/80">{t('shop.cart.include')}</span>
        </label>
        <button
          type="button"
          className="btn btn-ghost btn-sm btn-circle shrink-0"
          onClick={() => removeLine(line.id)}
          aria-label={t('common.delete')}
        >
          ✕
        </button>
      </div>
      <Link
        to={detailUrl}
        className="mb-3 flex min-w-0 max-w-full gap-3 no-underline text-base-content transition-colors hover:text-primary"
      >
        <figure className="mask mask-squircle flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden bg-base-300">
          <img
            src={imageUrl}
            alt={name ? t('shop.cart.line_image_alt', { name }) : ''}
            className="h-full w-full object-cover"
          />
        </figure>
        <div className="min-w-0 flex-1">
          <p className="font-medium break-words">{name}</p>
          {features.length > 0 ? (
            <p className="mt-1 text-sm text-base-content/70">
              {features.map((f) => `${f.name}: ${f.value}`).join(' · ')}
            </p>
          ) : null}
        </div>
      </Link>
      <dl className="grid grid-cols-2 gap-x-3 gap-y-2 text-sm">
        <dt className="text-base-content/70">{t('shop.price')}</dt>
        <dd className="text-end tabular-nums">{Number(line.unit_price).toFixed(2)} €</dd>
        <dt className="text-base-content/70">{t('shop.quantity')}</dt>
        <dd className="flex justify-end">
          {qtyLocked ? (
            <span className="tabular-nums font-medium">{line.quantity}</span>
          ) : (
            <input
              type="number"
              min={1}
              max={99}
              value={line.quantity}
              onChange={handleQuantityChange}
              className="input input-bordered input-sm w-16 text-center"
            />
          )}
        </dd>
        {showDoorHandColumn && needsDoorHand && line.product?.requires_door_hand ? (
          <>
            <dt className="col-span-2 text-base-content/70">{t('shop.cart.door_hand')}</dt>
            <dd className="col-span-2">
              <DoorHandPicker compact value={line.door_hand ?? null} onChange={handleDoorHandChange} />
            </dd>
          </>
        ) : null}
        {showDoorHandColumn && needsDoorHand && packComponents.length > 0 ? (
          <>
            <dt className="col-span-2 text-base-content/70">{t('shop.cart.door_hand')}</dt>
            <dd className="col-span-2">
              <PackDoorHandPickers
                components={packComponents}
                value={Object.fromEntries(
                  Object.entries(line.pack_door_hands ?? {}).map(([k, v]) => [Number(k), v]),
                )}
                onChange={handlePackDoorHandsChange}
              />
            </dd>
          </>
        ) : null}
        {showExtraKeysColumn && isExtraKeysAvailable ? (
          <>
            <dt className="text-base-content/70">{t('shop.cart.extra_keys')}</dt>
            <dd className="flex flex-col items-end gap-0.5">
              <input
                type="number"
                min={0}
                max={99}
                value={extraKeysQty}
                onChange={handleExtraKeysChange}
                className="input input-bordered input-sm w-16 text-center"
                aria-label={t('shop.cart.extra_keys')}
              />
              {extraKeyUnitPrice != null ? (
                <span className="text-xs text-base-content/70 tabular-nums">
                  {Number(extraKeyUnitPrice).toFixed(2)} €/u
                </span>
              ) : null}
            </dd>
          </>
        ) : null}
        {showKeyColorColumn && involvesKeys && keyColors.length > 0 ? (
          <>
            <dt className="min-w-0 text-base-content/70">{t('shop.cart.key_color')}</dt>
            <dd className="flex justify-end">
              <KeyColorSelect
                colors={keyColors}
                value={line.key_color_id ?? null}
                onChange={handleKeyColorChange}
                name={`cart-line-mobile-${line.id}-key-color`}
              />
            </dd>
          </>
        ) : null}
        {showKeysAllSameColumn && canChooseKeysDifferent ? (
          <>
            <dt className="min-w-0 text-base-content/70">{t('shop.cart.keys_all_same')}</dt>
            <dd className="flex justify-end">
              <input
                type="checkbox"
                className="checkbox checkbox-sm checkbox-primary"
                checked={keysAllSame}
                onChange={handleKeysAllDifferentChange}
                aria-label={t('shop.cart.keys_all_same')}
              />
            </dd>
          </>
        ) : null}
        <dt className="col-span-2 mt-1 border-t border-base-300 pt-2 text-base font-medium text-base-content">
          {t('shop.total')}
        </dt>
        <dd className="col-span-2 text-end text-base font-semibold tabular-nums text-primary">
          {Number(line.line_total).toFixed(2)} €
        </dd>
      </dl>
    </div>
  );
}

export default function CartPage() {
  const { t } = useTranslation();
  const { cart, loading, updateLine, removeLine, setInstallationRequested } = useCart();
  const [installSaving, setInstallSaving] = useState(false);
  const shipFlatCart = Number(cart.shipping_flat_eur ?? 9);
  const installationFeeCart =
    cart.installation_requested && cart.installation_fee_eur != null ? Number(cart.installation_fee_eur) : 0;
  const cartGrandTotal = Number(cart.total) + shipFlatCart + installationFeeCart;
  const installationTooltip = cart.installation_quote_required
    ? t('shop.cart.installation_quote_only_hint')
    : t('shop.cart.installation_tiers_hint');
  const showExtraKeysColumn = cart.lines?.some((line) => lineCanHaveExtraKeys(line));
  const showKeyColorColumn = cart.lines?.some(
    (line) => lineInvolvesKeys(line) && lineKeyColors(line).length > 0,
  );
  const showKeysAllSameColumn = cart.lines?.some((line) => lineCanChooseKeysAllSame(line));
  const showDoorHandColumn = cart.lines?.some((line) => lineRequiresDoorHand(line));
  const hasIncludedLines = cart.lines?.some((line) => cartLineIncluded(line));

  useEffect(() => {
    if (loading || !cart.lines?.length) return;
    trackViewCart(
      cart.lines.map((l) => ({
        product_id: l.product_id ?? l.product?.id,
        pack_id: l.pack_id ?? l.pack?.id,
        product_name: l.product?.name,
        pack_name: l.pack?.name,
        unit_price: l.unit_price ?? l.product?.price ?? l.pack?.price,
        quantity: l.quantity,
      })),
      cartGrandTotal,
    );
  }, [loading, cart.lines, cartGrandTotal]);

  const onInstallationChange = async (e) => {
    const checked = e.target.checked;
    setInstallSaving(true);
    try {
      await setInstallationRequested(checked);
    } finally {
      setInstallSaving(false);
    }
  };

  if (loading) {
    return (
      <div className="flex justify-center py-12">
        <span className="loading loading-spinner loading-lg" />
      </div>
    );
  }

  if (!cart.lines?.length) {
    return (
      <div className="mx-auto w-full min-w-0 max-w-5xl">
        <div className="mb-4">
          <PageTitle className="mb-0">{t('shop.cart')}</PageTitle>
        </div>
        <div className="text-center py-12">
          <p className="text-xl text-base-content/70 mb-4">{t('shop.cart.empty')}</p>
        <Link to="/products" className="btn btn-primary">
          {t('shop.products')}
        </Link>
        </div>
      </div>
    );
  }

  return (
    <div className="mx-auto w-full min-w-0 max-w-5xl">
      <div className="mb-4">
        <PageTitle className="mb-0">{t('shop.cart')}</PageTitle>
      </div>

      <div className="card overflow-hidden rounded-2xl border border-base-300 bg-base-100 shadow">
        <div className="md:hidden">
          {cart.lines.map((line) => (
            <CartLineMobile
              key={line.id}
              line={line}
              updateLine={updateLine}
              removeLine={removeLine}
              showExtraKeysColumn={showExtraKeysColumn}
              showKeyColorColumn={showKeyColorColumn}
              showKeysAllSameColumn={showKeysAllSameColumn}
              showDoorHandColumn={showDoorHandColumn}
              t={t}
            />
          ))}
        </div>
        <div className="hidden min-w-0 max-w-full overflow-x-auto md:block">
          <table className="table">
            <thead>
              <tr className="border-b border-base-300 bg-base-100">
                <th className="w-12 text-center" aria-label={t('shop.cart.include')} />
                <th>{t('shop.products')}</th>
                <th className="whitespace-nowrap text-center">{t('shop.price')}</th>
                <th className="whitespace-nowrap text-center">{t('shop.quantity')}</th>
                {showDoorHandColumn ? (
                  <th className="whitespace-nowrap text-center">{t('shop.cart.door_hand')}</th>
                ) : null}
                {showExtraKeysColumn ? (
                  <th className="whitespace-nowrap text-center">{t('shop.cart.extra_keys')}</th>
                ) : null}
                {showKeyColorColumn ? (
                  <th className="whitespace-nowrap text-center">{t('shop.cart.key_color')}</th>
                ) : null}
                {showKeysAllSameColumn ? (
                  <th className="whitespace-nowrap text-center" title={t('shop.cart.keys_all_same_tooltip')}>
                    {t('shop.cart.keys_all_same')}
                  </th>
                ) : null}
                <th className="whitespace-nowrap text-right">{t('shop.total')}</th>
                <th className="w-12 text-center" />
              </tr>
            </thead>
            <tbody>
              {cart.lines.map((line) => (
                <CartLine
                  key={line.id}
                  line={line}
                  updateLine={updateLine}
                  removeLine={removeLine}
                  showExtraKeysColumn={showExtraKeysColumn}
                  showKeyColorColumn={showKeyColorColumn}
                  showKeysAllSameColumn={showKeysAllSameColumn}
                  showDoorHandColumn={showDoorHandColumn}
                  t={t}
                />
              ))}
            </tbody>
          </table>
        </div>

        <div className="flex flex-col gap-4 border-t border-base-300 bg-base-100 p-4 sm:flex-row sm:items-end sm:justify-between">
          <label
            className={[
              'cart-install-cta sm:shrink-0',
              cart.installation_requested ? 'cart-install-cta--on' : '',
              installSaving ? 'cart-install-cta--saving' : '',
            ]
              .filter(Boolean)
              .join(' ')}
          >
            <input
              type="checkbox"
              className="cart-install-cta__input"
              role="switch"
              checked={!!cart.installation_requested}
              onChange={onInstallationChange}
              disabled={installSaving}
              aria-checked={!!cart.installation_requested}
              aria-label={t('shop.cart.request_installation')}
              aria-describedby="cart-install-cta-subtitle"
            />
            <span className="cart-install-cta__icon" aria-hidden="true">
              <svg width={0} height={0} className="absolute" aria-hidden="true" focusable="false">
                <defs>
                  <linearGradient id="cart-install-wrench-grad" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stopColor="#f75211" />
                    <stop offset="100%" stopColor="#8b2400" />
                  </linearGradient>
                </defs>
              </svg>
              <IconWrench
                className="cart-install-cta__wrench"
                strokeWidth={2}
                stroke={cart.installation_requested ? 'url(#cart-install-wrench-grad)' : 'currentColor'}
              />
            </span>
            <span className="cart-install-cta__body">
              <span className="cart-install-cta__title-row">
                <span className="cart-install-cta__title">{t('shop.cart.request_installation')}</span>
                <span
                  className="cart-install-cta__info tooltip tooltip-top sm:tooltip-right"
                  data-tip={installationTooltip}
                >
                  <button
                    type="button"
                    className="cart-install-cta__info-btn"
                    aria-label={installationTooltip}
                    onClick={(e) => {
                      e.preventDefault();
                      e.stopPropagation();
                    }}
                  >
                    i
                  </button>
                </span>
              </span>
              <span id="cart-install-cta-subtitle" className="cart-install-cta__subtitle">
                {cart.installation_requested
                  ? t('shop.cart.installation_cta_on_subtitle')
                  : t('shop.cart.installation_cta_off_subtitle')}
              </span>
            </span>
            <span className="cart-install-cta__switch" aria-hidden="true">
              <span className="cart-install-cta__thumb" />
            </span>
          </label>

          <div className="flex w-full flex-col items-stretch gap-4 sm:w-auto sm:flex-row sm:items-end sm:justify-end">
            <div className="space-y-1 text-sm sm:text-end">
              <p className="m-0 text-base-content/80">
                <span className="font-medium text-base-content">{t('shop.subtotal')}:</span>{' '}
                <span className="tabular-nums">{Number(cart.total).toFixed(2)} €</span>
              </p>
              <p className="m-0 text-base-content/80">
                <span className="font-medium text-base-content">{t('shop.shipping_flat')}:</span>{' '}
                <span className="tabular-nums">{shipFlatCart.toFixed(2)} €</span>
              </p>
              {installationFeeCart > 0 ? (
                <p className="m-0 text-base-content/80">
                  <span className="font-medium text-base-content">{t('shop.order.installation_fee')}:</span>{' '}
                  <span className="tabular-nums">{installationFeeCart.toFixed(2)} €</span>
                </p>
              ) : null}
              <p className="m-0 text-lg font-bold text-primary">
                <span className="font-semibold text-base-content">
                  {installationFeeCart > 0 ? t('checkout.total_due_estimate') : t('shop.total_with_shipping')}:
                </span>{' '}
                <span className="tabular-nums">
                  {(installationFeeCart > 0
                    ? cartGrandTotal
                    : Number(cart.total_with_shipping ?? cart.total + shipFlatCart)
                  ).toFixed(2)}{' '}
                  €
                </span>
              </p>
            </div>
            <div className="flex flex-col items-center gap-2 sm:items-end sm:justify-end">
              {hasIncludedLines ? (
                <Link to="/checkout" className="btn btn-brand-gradient">
                  {t('shop.checkout')}
                </Link>
              ) : (
                <>
                  <p className="m-0 text-sm text-base-content/70">{t('shop.cart.none_included')}</p>
                  <button type="button" className="btn btn-brand-gradient" disabled>
                    {t('shop.checkout')}
                  </button>
                </>
              )}
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
