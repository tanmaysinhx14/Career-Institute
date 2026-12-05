"use client";

import { useEffect } from "react";

export function ClientDateCounters() {
  useEffect(() => {
    const now = new Date();
    const today = Date.UTC(now.getFullYear(), now.getMonth(), now.getDate());

    document.querySelectorAll<HTMLElement>("[data-days-since]").forEach((element) => {
      const value = element.dataset.daysSince;
      if (!value) return;

      const updated = new Date(`${value}T00:00:00Z`);
      if (Number.isNaN(updated.getTime())) return;

      const lastUpdated = Date.UTC(
        updated.getUTCFullYear(),
        updated.getUTCMonth(),
        updated.getUTCDate(),
      );
      element.textContent = String(Math.floor((today - lastUpdated) / 86_400_000));
    });
  }, []);

  return null;
}
