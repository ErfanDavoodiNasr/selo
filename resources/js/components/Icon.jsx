import React from 'react';

export default function Icon({name, className}) {
    return <span className={['material-symbols-rounded', className].filter(Boolean).join(' ')}
                 aria-hidden="true">{name}</span>;
}
