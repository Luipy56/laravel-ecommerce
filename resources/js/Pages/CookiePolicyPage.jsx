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

export default function CookiePolicyPage() {
  const { t } = useTranslation();

  return (
    <div className="mx-auto w-full min-w-0 max-w-3xl space-y-8 pb-12">
      <PageTitle title={t('cookie_policy.title')} />

      <div className="text-sm text-base-content/70 border-b border-base-300 pb-4 flex flex-col gap-1">
        <span>{t('cookie_policy.version_date', { date: '2026-12-07' })}</span>
        <span className="text-xs">{t('cookie_policy.intro_note')}</span>
      </div>

      <Section title={t('cookie_policy.s1_title')}>
        <p>{t('cookie_policy.s1_body')}</p>
      </Section>

      <Section title={t('cookie_policy.s2_title')}>
        <p>{t('cookie_policy.s2_intro')}</p>
        <div className="overflow-x-auto">
          <table className="table table-sm w-full">
            <thead>
              <tr>
                <th>{t('cookie_policy.col_name')}</th>
                <th>{t('cookie_policy.col_type')}</th>
                <th>{t('cookie_policy.col_purpose')}</th>
                <th>{t('cookie_policy.col_duration')}</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td>{t('cookie_policy.r1_name')}</td>
                <td>{t('cookie_policy.r1_type')}</td>
                <td>{t('cookie_policy.r1_purpose')}</td>
                <td>{t('cookie_policy.r1_duration')}</td>
              </tr>
              <tr>
                <td>{t('cookie_policy.r2_name')}</td>
                <td>{t('cookie_policy.r2_type')}</td>
                <td>{t('cookie_policy.r2_purpose')}</td>
                <td>{t('cookie_policy.r2_duration')}</td>
              </tr>
              <tr>
                <td>{t('cookie_policy.r3_name')}</td>
                <td>{t('cookie_policy.r3_type')}</td>
                <td>{t('cookie_policy.r3_purpose')}</td>
                <td>{t('cookie_policy.r3_duration')}</td>
              </tr>
              <tr>
                <td>{t('cookie_policy.r4_name')}</td>
                <td>{t('cookie_policy.r4_type')}</td>
                <td>{t('cookie_policy.r4_purpose')}</td>
                <td>{t('cookie_policy.r4_duration')}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <p className="text-xs text-base-content/60">{t('cookie_policy.s2_note')}</p>
      </Section>

      <Section title={t('cookie_policy.s3_title')}>
        <p>{t('cookie_policy.s3_body')}</p>
        <p>
          <button
            type="button"
            className="link link-primary"
            onClick={() => window.dispatchEvent(new Event('serra:open-cookie-settings'))}
          >
            {t('cookies.settings_link')}
          </button>
        </p>
      </Section>

      <Section title={t('cookie_policy.s4_title')}>
        <p>
          {t('cookie_policy.s4_body')}{' '}
          <Link to="/privacy-policy" className="link link-primary">
            {t('footer.privacy_policy')}
          </Link>
          .
        </p>
      </Section>
    </div>
  );
}
