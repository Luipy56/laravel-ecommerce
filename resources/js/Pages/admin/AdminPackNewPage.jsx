import React, { useCallback, useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { api } from '../../api';
import PageTitle from '../../components/PageTitle';
import AdminPackForm from '../../components/admin/AdminPackForm';
import { useAdminToast } from '../../contexts/AdminToastContext';

export default function AdminPackNewPage() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const { showSuccess } = useAdminToast();
  const [products, setProducts] = useState([]);
  const [keyColors, setKeyColors] = useState([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');

  const fetchProducts = useCallback(async () => {
    try {
      const { data } = await api.get('admin/products', { params: { per_page: 500 } });
      if (data.success) setProducts(data.data || []);
    } catch {
      setProducts([]);
    }
  }, []);

  const fetchKeyColors = useCallback(async () => {
    try {
      const { data } = await api.get('admin/key-colors', { params: { is_active: 1, per_page: 100 } });
      if (data.success) setKeyColors(data.data || []);
    } catch {
      setKeyColors([]);
    }
  }, []);

  useEffect(() => {
    fetchProducts();
    fetchKeyColors();
  }, [fetchProducts, fetchKeyColors]);

  const handleSubmit = async (payload) => {
    setError('');
    setLoading(true);
    try {
      // JSON create first — nested objects break when coerced through FormData.
      const { files, ...rest } = payload;
      const { data } = await api.post('admin/packs', rest);
      if (!data.success || !data.data?.id) {
        setError(data.message || t('common.error'));
        return;
      }
      const packId = data.data.id;
      let imageWarning = '';
      if (files?.length) {
        try {
          const formData = new FormData();
          files.forEach((f) => formData.append('images[]', f));
          await api.post(`admin/packs/${packId}/images`, formData);
        } catch (imgErr) {
          const errs = imgErr.response?.data?.errors;
          imageWarning =
            imgErr.response?.data?.message ||
            (errs && typeof errs === 'object' ? Object.values(errs).flat().find(Boolean) : null) ||
            t('common.error');
        }
      }
      if (imageWarning) {
        showSuccess(`${t('common.saved')} · ${imageWarning}`);
      } else {
        showSuccess(t('common.saved'));
      }
      navigate(`/admin/packs/${packId}`);
    } catch (err) {
      if (err.response?.status === 401) navigate('/admin/login');
      else {
        const errs = err.response?.data?.errors;
        const first =
          err.response?.data?.message ||
          (errs && typeof errs === 'object' ? Object.values(errs).flat().find(Boolean) : null);
        setError(first || t('common.error'));
      }
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <PageTitle className="mb-0">{t('admin.packs.new')}</PageTitle>
        <Link to="/admin/packs" className="btn btn-ghost btn-sm shrink-0">
          {t('common.back')}
        </Link>
      </div>
      <div className="card bg-base-100 shadow border border-base-200">
        <div className="card-body">
          <AdminPackForm products={products} keyColors={keyColors} onSubmit={handleSubmit} loading={loading} error={error} />
        </div>
      </div>
    </div>
  );
}
