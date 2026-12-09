import React, { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';

const LEFT_IMG = '/images/door-hand/izquierda.png';
const RIGHT_IMG = '/images/door-hand/derecha.png';

/**
 * Required left/right door-hand selector with mini diagrams and a help dialog.
 */
export default function DoorHandPicker({
  value = null,
  onChange,
  disabled = false,
  label = null,
  required = true,
  compact = false,
}) {
  const { t } = useTranslation();
  const helpId = useId();
  const [helpOpen, setHelpOpen] = useState(false);
  const groupLabel = label || t('shop.door_hand.select');

  const Option = ({ hand, img, text }) => {
    const selected = value === hand;
    return (
      <button
        type="button"
        disabled={disabled}
        onClick={() => onChange?.(hand)}
        aria-pressed={selected}
        className={[
          'flex flex-col items-center gap-1.5 rounded-lg border p-2 text-center transition-colors',
          compact ? 'min-w-[5.5rem]' : 'min-w-[7rem] sm:min-w-[8.5rem]',
          selected
            ? 'border-primary bg-primary/10 ring-2 ring-primary/40'
            : 'border-base-300 bg-base-100 hover:border-primary/50',
          disabled ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer',
        ].join(' ')}
      >
        <img
          src={img}
          alt=""
          className={compact ? 'h-14 w-auto object-contain' : 'h-20 w-auto object-contain sm:h-24'}
          loading="lazy"
        />
        <span className={`font-medium ${compact ? 'text-xs' : 'text-sm'}`}>{text}</span>
      </button>
    );
  };

  return (
    <div className="space-y-2">
      <div className="flex items-center gap-2 flex-wrap">
        <p className="text-sm font-medium">
          {groupLabel}
          {required ? <span className="text-error"> *</span> : null}
        </p>
        <button
          type="button"
          className="btn btn-ghost btn-xs btn-circle"
          aria-label={t('shop.product.door_hand_help')}
          aria-controls={helpId}
          onClick={() => setHelpOpen(true)}
        >
          ?
        </button>
      </div>
      <div className="flex flex-wrap gap-2" role="group" aria-label={groupLabel}>
        <Option hand="left" img={LEFT_IMG} text={t('shop.door_hand.left')} />
        <Option hand="right" img={RIGHT_IMG} text={t('shop.door_hand.right')} />
      </div>

      {helpOpen && (
        <dialog className="modal modal-open" id={helpId} aria-labelledby={`${helpId}-title`}>
          <div className="modal-box max-w-2xl">
            <h3 id={`${helpId}-title`} className="font-bold text-lg">{t('shop.door_hand.help_title')}</h3>
            <p className="py-3 text-sm leading-relaxed text-base-content/80">{t('shop.door_hand.help_body')}</p>
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <figure className="space-y-2">
                <img src={LEFT_IMG} alt={t('shop.door_hand.left')} className="w-full rounded-lg border border-base-300 bg-base-200 object-contain" />
                <figcaption className="text-center text-sm font-medium">{t('shop.door_hand.left')}</figcaption>
              </figure>
              <figure className="space-y-2">
                <img src={RIGHT_IMG} alt={t('shop.door_hand.right')} className="w-full rounded-lg border border-base-300 bg-base-200 object-contain" />
                <figcaption className="text-center text-sm font-medium">{t('shop.door_hand.right')}</figcaption>
              </figure>
            </div>
            <div className="modal-action">
              <button type="button" className="btn" onClick={() => setHelpOpen(false)}>
                {t('common.close')}
              </button>
            </div>
          </div>
          <form method="dialog" className="modal-backdrop">
            <button type="submit" onClick={() => setHelpOpen(false)}>{t('common.close')}</button>
          </form>
        </dialog>
      )}
    </div>
  );
}

/**
 * Pack: one picker per component that requires door hand.
 * value shape: { [productId]: 'left'|'right' }
 */
export function PackDoorHandPickers({ components = [], value = {}, onChange, disabled = false }) {
  const { t } = useTranslation();
  if (!components.length) return null;

  return (
    <div className="space-y-4">
      <p className="text-sm font-medium">{t('shop.door_hand.select')}</p>
      {components.map((c) => {
        const pid = c.product_id ?? c.id;
        const name = c.name || c.code || String(pid);
        return (
          <DoorHandPicker
            key={pid}
            compact
            label={name}
            value={value[pid] ?? value[String(pid)] ?? null}
            disabled={disabled}
            onChange={(hand) => {
              onChange?.({ ...value, [pid]: hand });
            }}
          />
        );
      })}
    </div>
  );
}
