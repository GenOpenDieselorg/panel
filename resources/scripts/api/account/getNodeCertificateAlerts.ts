import http from '@/api/http';

export interface NodeCertificateAlert {
    nodeId: number;
    nodeName: string;
    host: string;
    port: number;
    expiresAt: Date | null;
    daysLeft: number | null;
    expired: boolean;
    expiring: boolean;
    error: string | null;
    checkedAt: Date | null;
}

interface RawNodeCertificateAlert {
    node_id: number;
    node_name: string;
    host: string;
    port: number;
    expires_at: string | null;
    days_left: number | null;
    expired: boolean;
    expiring: boolean;
    error: string | null;
    checked_at: string | null;
}

// The backend only returns data for user #1; every other account receives an empty list.
export default (): Promise<NodeCertificateAlert[]> => {
    return new Promise((resolve, reject) => {
        http.get('/api/client/node-certificates/alerts')
            .then(({ data }) =>
                resolve(
                    ((data?.data ?? []) as RawNodeCertificateAlert[]).map((alert) => ({
                        nodeId: alert.node_id,
                        nodeName: alert.node_name,
                        host: alert.host,
                        port: alert.port,
                        expiresAt: alert.expires_at ? new Date(alert.expires_at) : null,
                        daysLeft: alert.days_left,
                        expired: alert.expired,
                        expiring: alert.expiring,
                        error: alert.error,
                        checkedAt: alert.checked_at ? new Date(alert.checked_at) : null,
                    }))
                )
            )
            .catch(reject);
    });
};
