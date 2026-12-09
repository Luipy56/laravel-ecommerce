import './StrikethroughPrice.scss';
import React from 'react';

/**
 * Presentational “was” / list price: grey text with a red diagonal strike.
 * Font size is inherited (or set via className) so it can match the selling price.
 */
export default function StrikethroughPrice({ children, className = '', ...rest }) {
  if (children == null || children === '') return null;

  return (
    <span
      className={['strikethrough-price', className].filter(Boolean).join(' ')}
      {...rest}
    >
      {children}
    </span>
  );
}
