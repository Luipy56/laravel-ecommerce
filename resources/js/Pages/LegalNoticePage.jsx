import React from 'react';
import { Link } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import PageTitle from '../components/PageTitle';

function Section({ title, children }) {
  return (
    <section className="card bg-base-100 border border-base-300 p-4 sm:p-6 flex flex-col gap-3">
      <h2 className="text-lg font-semibold text-base-content">{title}</h2>
      <div className="text-sm text-base-content/80 flex flex-col gap-2">{children}</div>
    </section>
  );
}

function SubSection({ title, children }) {
  return (
    <div className="flex flex-col gap-1">
      <h3 className="text-sm font-semibold text-base-content">{title}</h3>
      <div className="text-sm text-base-content/80">{children}</div>
    </div>
  );
}

function InfoRow({ label, value }) {
  return (
    <div className="flex flex-wrap gap-x-3 gap-y-0.5">
      <span className="font-medium text-base-content/70 min-w-32">{label}:</span>
      <span className="text-base-content/90">{value}</span>
    </div>
  );
}

export default function LegalNoticePage() {
  const { t } = useTranslation();
  const contactEmail = 'empresa@serralleriasolidaria.cat';

  return (
    <div className="mx-auto w-full min-w-0 max-w-3xl space-y-8 pb-12">
      <PageTitle title={t('legal_notice.title')} />

      <div className="text-sm text-base-content/70 border-b border-base-300 pb-4 flex flex-col gap-1">
        <span>{t('legal_notice.version_date', { date: '2026-12-07' })}</span>
        <span className="text-xs">{t('legal_notice.lssi_note')}</span>
      </div>

      <Section title={t('legal_notice.s1_title')}>
        <p>{t('legal_notice.s1_body')}</p>
        <div className="flex flex-col gap-1 mt-1">
          <InfoRow label={t('legal_notice.s1_legal_name')} value={t('legal_notice.s1_legal_name_value')} />
          <InfoRow label={t('legal_notice.s1_nif')} value={t('legal_notice.s1_nif_value')} />
          <InfoRow label={t('legal_notice.s1_registry')} value={t('legal_notice.s1_registry_value')} />
          <InfoRow label={t('legal_notice.s1_rep')} value={t('legal_notice.s1_rep_value')} />
          <InfoRow label={t('legal_notice.s1_address')} value={t('legal_notice.s1_address_value')} />
          <InfoRow label={t('legal_notice.s1_phone')} value={t('legal_notice.s1_phone_value')} />
          <InfoRow label={t('legal_notice.s1_site')} value="https://serralleriasolidaria.cat" />
        </div>
        <p>
          {t('legal_notice.s1_contact')}{' '}
          <a href={`mailto:${contactEmail}`} className="link link-primary">
            {contactEmail}
          </a>
        </p>
      </Section>

      <Section title={t('legal_notice.s2_title')}>
        <p>{t('legal_notice.s2_body')}</p>
        <SubSection title={t('legal_notice.s2_disclaimer_title')}>
          {t('legal_notice.s2_disclaimer')}
        </SubSection>
      </Section>

      <Section title={t('legal_notice.s3_title')}>
        <p>{t('legal_notice.s3_body')}</p>
      </Section>

      <Section title={t('legal_notice.s4_title')}>
        <p>{t('legal_notice.s4_body')}</p>
      </Section>

      <Section title={t('legal_notice.s5_title')}>
        <p>{t('legal_notice.s5_body')}</p>
        <p>
          {t('legal_notice.s5_related')}{' '}
          <Link to="/privacy-policy" className="link link-primary">
            {t('footer.privacy_policy')}
          </Link>
          {', '}
          <Link to="/cookies" className="link link-primary">
            {t('footer.cookies')}
          </Link>
          {', '}
          <Link to="/terms" className="link link-primary">
            {t('footer.terms')}
          </Link>
          .
        </p>
      </Section>
    </div>
  );
}
