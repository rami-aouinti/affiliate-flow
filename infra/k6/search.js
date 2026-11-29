import http from 'k6/http';
import { check, sleep } from 'k6';

const base = __ENV.BASE_URL || 'http://search-service:8080';
const key = __ENV.PUBLISHER_KEY;
const token = __ENV.TOKEN;
const mode = __ENV.SEARCH_MODE || 'basic';
const vus = Number(__ENV.VUS || 2);
const duration = __ENV.DURATION || '30s';
const maxP95 = Number(__ENV.MAX_P95_MS || 2000);
if (!key && !token) throw new Error('Provide PUBLISHER_KEY or TOKEN');
if (!['basic', 'advanced', 'compare', 'history'].includes(mode)) throw new Error('Invalid SEARCH_MODE');
const paths = {
  basic: '/api/v1/offers?q=smartphone',
  advanced: '/api/v1/search/advanced?q=smartfone',
  compare: '/api/v1/products/4006381333931/compare',
  history: '/api/v1/products/4006381333931/price-history',
};
export const options = {
  scenarios: { search: { executor: 'constant-vus', vus, duration, gracefulStop: '10s' } },
  thresholds: {
    http_req_failed: ['rate<0.01'],
    checks: ['rate>0.99'],
    http_req_duration: ['p(95)<' + maxP95],
  },
  summaryTrendStats: ['avg', 'min', 'med', 'max', 'p(90)', 'p(95)', 'p(99)'],
};
export default function () {
  const headers = token ? { Authorization: 'Bearer ' + token } : { 'X-Api-Key': key };
  const res = http.get(base + paths[mode], { headers, timeout: '10s', redirects: 0, tags: { name: mode } });
  check(res, {
    'HTTP 200': r => r.status === 200,
    'valid response with items': r => {
      try { return Array.isArray(r.json('items')); } catch (_) { return false; }
    },
    'expected backend': r => !__ENV.EXPECT_SEARCH_HEADER || r.headers['X-Affiliate-Backend'] === 'search-service',
  });
  sleep(Number(__ENV.PAUSE_SECONDS || 1));
}
