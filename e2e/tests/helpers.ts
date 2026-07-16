import { Page, expect } from '@playwright/test';

export const CREDENTIALS = {
  superAdmin: { email: 'admin@restaurant-erp.com', password: 'password' },
  owner: { email: 'owner@demo-restaurant.com', password: 'password' },
};

export async function login(page: Page, who: keyof typeof CREDENTIALS = 'owner') {
  const creds = CREDENTIALS[who];
  await page.goto('/login');
  await page.getByLabel(/البريد|email/i).fill(creds.email);
  await page.getByLabel(/كلمة المرور|password/i).fill(creds.password);
  await page.getByRole('button', { name: /دخول|تسجيل الدخول|login/i }).click();
  await expect(page).toHaveURL(/\/(dashboard|$)/, { timeout: 10_000 });
}
