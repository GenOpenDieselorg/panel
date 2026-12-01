import React from 'react';
import useSWR from 'swr';
import getNodeCertificateAlerts, { NodeCertificateAlert } from '@/api/account/getNodeCertificateAlerts';
import { Alert } from '@/components/elements/alert';

const formatDate = (date: Date) =>
    date.toLocaleString('pl-PL', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    });

const pluralizeDays = (days: number) => {
    if (days === 1) return 'dzień';

    return 'dni';
};

const describe = (alert: NodeCertificateAlert): string => {
    if (alert.expiring && alert.expiresAt && alert.daysLeft !== null) {
        const date = formatDate(alert.expiresAt);

        if (alert.expired) {
            const ago = Math.floor((Date.now() - alert.expiresAt.getTime()) / 86400000);

            return ago <= 0
                ? `Certyfikat węzła ${alert.nodeName} wygasł (${date}).`
                : `Certyfikat węzła ${alert.nodeName} wygasł ${ago} ${pluralizeDays(ago)} temu (${date}).`;
        }

        return alert.daysLeft <= 0
            ? `Certyfikat węzła ${alert.nodeName} wygasa dzisiaj (${date}).`
            : `Certyfikat węzła ${alert.nodeName} wygasa za ${alert.daysLeft} ${pluralizeDays(
                  alert.daysLeft
              )} (${date}).`;
    }

    return `Nie udało się sprawdzić certyfikatu węzła ${alert.nodeName} (${alert.host}:${alert.port}): ${alert.error}`;
};

// Shown on the dashboard to user #1 only; the endpoint returns an empty list for everyone else.
export default () => {
    const { data } = useSWR<NodeCertificateAlert[]>('/api/client/node-certificates/alerts', getNodeCertificateAlerts, {
        revalidateOnFocus: false,
        shouldRetryOnError: false,
    });

    if (!data || data.length === 0) {
        return null;
    }

    return (
        <div className={'mb-4 space-y-2'}>
            {data.map((alert) => (
                <Alert key={alert.nodeId} type={alert.expired || !alert.expiring ? 'danger' : 'warning'}>
                    <span className={'text-sm'}>
                        {describe(alert)}
                        {alert.expiring && alert.error && (
                            <span className={'block text-xs text-neutral-300'}>
                                Ostatnie sprawdzenie nie powiodło się: {alert.error}
                            </span>
                        )}
                    </span>
                </Alert>
            ))}
        </div>
    );
};
