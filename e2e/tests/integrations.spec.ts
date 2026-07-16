import { test, expect } from '@playwright/test';
import { login } from './helpers';

test.describe('Integrations management UI', () => {
  test.beforeEach(async ({ page }) => {
    await login(page, 'owner');
  });

  test('renders four tabs and switches between them', async ({ page }) => {
    await page.goto('/integrations');
    await expect(page.getByRole('heading', { name: 'التكاملات' })).toBeVisible();

    const tabs = ['WhatsApp', 'SMS', 'الدفع', 'السجلات'];
    for (const label of tabs) {
      await expect(page.getByRole('button', { name: label })).toBeVisible();
    }

    await page.getByRole('button', { name: 'SMS' }).click();
    await expect(page.getByText('الرسائل النصية SMS')).toBeVisible();

    await page.getByRole('button', { name: 'الدفع' }).click();
    await expect(page.getByText('بوّابة الدفع')).toBeVisible();

    await page.getByRole('button', { name: 'السجلات' }).click();
    await expect(page.getByRole('columnheader', { name: 'القناة' })).toBeVisible();
  });

  test('saves a WhatsApp Log provider setting and persists active state', async ({ page }) => {
    await page.goto('/integrations');

    const activeCheckbox = page.getByRole('checkbox', { name: 'تفعيل القناة' });
    await activeCheckbox.check();
    await page.getByRole('button', { name: 'حفظ' }).click();
    await expect(page.getByText('تم حفظ الإعدادات')).toBeVisible();

    await page.reload();
    await expect(page.getByText('مُفعَّل').first()).toBeVisible();
  });

  test('sends a manual WhatsApp test message via Log provider', async ({ page }) => {
    await page.goto('/integrations');

    const activeCheckbox = page.getByRole('checkbox', { name: 'تفعيل القناة' });
    if (!(await activeCheckbox.isChecked())) {
      await activeCheckbox.check();
      await page.getByRole('button', { name: 'حفظ' }).click();
      await expect(page.getByText('تم حفظ الإعدادات')).toBeVisible();
      await page.reload();
    }

    await page.locator('input[dir="ltr"]').fill('+9647712345678');
    await page.getByRole('button', { name: 'اختبار' }).click();
    await expect(page.getByText(/تم الإرسال/)).toBeVisible({ timeout: 10_000 });

    await page.getByRole('button', { name: 'السجلات' }).click();
    await expect(page.getByRole('cell', { name: '+9647712345678' }).first()).toBeVisible();
    await expect(page.getByRole('cell', { name: 'تم الإرسال' }).first()).toBeVisible();
  });

  test('filters the integrations log by channel', async ({ page }) => {
    await page.goto('/integrations');
    await page.getByRole('button', { name: 'السجلات' }).click();

    const channelSelect = page.locator('select').first();
    await channelSelect.selectOption('sms');
    await page.waitForTimeout(500);

    await channelSelect.selectOption('whatsapp');
    await page.waitForTimeout(500);
    await expect(page.getByRole('columnheader', { name: 'الحدث' })).toBeVisible();
  });
});
