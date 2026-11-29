import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
  stages: [{ duration: '10s', target: 3 }, { duration: '20s', target: 5 }, { duration: '10s', target: 0 }],
  thresholds: { http_req_failed: ['rate<0.01'], http_req_duration: ['p(95)<500'], checks: ['rate>0.99'] },
};
export default function () {
  const response = http.get((__ENV.BASE_URL || 'http://localhost:8090') + '/api/v1/offers?limit=20', {
    headers: { 'X-Api-Key': __ENV.PUBLISHER_KEY || '' },
  });
  check(response, { 'HTTP 200': r => r.status === 200 });
  sleep(1);
}
