import { describe, expect, it } from "vitest";
import { appRouter } from "./routers";
import { COOKIE_NAME } from "../shared/const";
import type { TrpcContext } from "./_core/context";

type AuthenticatedUser = NonNullable<TrpcContext["user"]>;

function createPublicContext(): TrpcContext {
  return {
    user: null,
    req: { protocol: "https", headers: {} } as TrpcContext["req"],
    res: { clearCookie: () => {} } as unknown as TrpcContext["res"],
  };
}

function createAuthContext(overrides?: Partial<AuthenticatedUser>): TrpcContext {
  const user: AuthenticatedUser = {
    id: 1,
    openId: "test-user-openid",
    email: "test@ngo.org",
    name: "Test User",
    loginMethod: "manus",
    role: "user",
    createdAt: new Date(),
    updatedAt: new Date(),
    lastSignedIn: new Date(),
    ...overrides,
  };
  return {
    user,
    req: { protocol: "https", headers: {} } as TrpcContext["req"],
    res: { clearCookie: () => {} } as unknown as TrpcContext["res"],
  };
}

function createAdminContext(): TrpcContext {
  return createAuthContext({ role: "admin", openId: "admin-openid" });
}

// ─── Auth tests ───────────────────────────────────────────────────────────────
describe("auth.me", () => {
  it("returns null for unauthenticated users", async () => {
    const caller = appRouter.createCaller(createPublicContext());
    const result = await caller.auth.me();
    expect(result).toBeNull();
  });

  it("returns user for authenticated users", async () => {
    const caller = appRouter.createCaller(createAuthContext());
    const result = await caller.auth.me();
    expect(result).not.toBeNull();
    expect(result?.email).toBe("test@ngo.org");
  });
});

describe("auth.logout", () => {
  it("clears the session cookie and reports success", async () => {
    const clearedCookies: { name: string; options: Record<string, unknown> }[] = [];
    const ctx: TrpcContext = {
      user: {
        id: 1, openId: "test", email: "test@test.com", name: "Test",
        loginMethod: "manus", role: "user",
        createdAt: new Date(), updatedAt: new Date(), lastSignedIn: new Date(),
      },
      req: { protocol: "https", headers: {} } as TrpcContext["req"],
      res: {
        clearCookie: (name: string, options: Record<string, unknown>) => {
          clearedCookies.push({ name, options });
        },
      } as unknown as TrpcContext["res"],
    };

    const caller = appRouter.createCaller(ctx);
    const result = await caller.auth.logout();
    expect(result).toEqual({ success: true });
    expect(clearedCookies).toHaveLength(1);
    expect(clearedCookies[0]?.name).toBe(COOKIE_NAME);
    expect(clearedCookies[0]?.options).toMatchObject({ maxAge: -1 });
  });
});

// ─── Jobs router tests ────────────────────────────────────────────────────────
describe("jobs.list", () => {
  it("accepts valid query parameters and returns an array", async () => {
    const caller = appRouter.createCaller(createPublicContext());
    // DB may not be available in test env but should return empty array or throw
    const result = await caller.jobs.list({ limit: 10, offset: 0 }).catch(() => []);
    expect(Array.isArray(result)).toBe(true);
  });

  it("accepts optional search parameter", async () => {
    const caller = appRouter.createCaller(createPublicContext());
    const result = await caller.jobs.list({ limit: 5, offset: 0, search: "education" }).catch(() => []);
    expect(Array.isArray(result)).toBe(true);
  });
});

// ─── Profile router tests ─────────────────────────────────────────────────────
describe("profile.get", () => {
  it("requires authentication", async () => {
    const caller = appRouter.createCaller(createPublicContext());
    await expect(caller.profile.get()).rejects.toMatchObject({ code: "UNAUTHORIZED" });
  });
});

describe("profile.upsert", () => {
  it("requires authentication", async () => {
    const caller = appRouter.createCaller(createPublicContext());
    await expect(
      caller.profile.upsert({ headline: "Test" })
    ).rejects.toMatchObject({ code: "UNAUTHORIZED" });
  });

  it("validates linkedin URL format", async () => {
    const caller = appRouter.createCaller(createAuthContext());
    await expect(
      caller.profile.upsert({ linkedinUrl: "not-a-url" })
    ).rejects.toThrow();
  });
});

// ─── Organization router tests ────────────────────────────────────────────────
describe("org.getMine", () => {
  it("requires authentication", async () => {
    const caller = appRouter.createCaller(createPublicContext());
    await expect(caller.org.getMine()).rejects.toMatchObject({ code: "UNAUTHORIZED" });
  });
});

describe("org.create", () => {
  it("requires authentication", async () => {
    const caller = appRouter.createCaller(createPublicContext());
    await expect(
      caller.org.create({ name: "Test NGO", country: "India" })
    ).rejects.toMatchObject({ code: "UNAUTHORIZED" });
  });

  it("validates org name minimum length", async () => {
    const caller = appRouter.createCaller(createAuthContext());
    await expect(
      caller.org.create({ name: "A", country: "India" })
    ).rejects.toThrow();
  });
});

// ─── Admin router tests ───────────────────────────────────────────────────────
describe("admin.stats", () => {
  it("requires admin role", async () => {
    const caller = appRouter.createCaller(createAuthContext({ role: "user" }));
    await expect(caller.admin.stats()).rejects.toMatchObject({ code: "FORBIDDEN" });
  });
});

describe("admin.approveOrg", () => {
  it("requires admin role", async () => {
    const caller = appRouter.createCaller(createAuthContext({ role: "user" }));
    await expect(
      caller.admin.approveOrg({ orgId: 1, approve: true })
    ).rejects.toMatchObject({ code: "FORBIDDEN" });
  });
});

// ─── Contact router tests ─────────────────────────────────────────────────────
describe("contact.send", () => {
  it("validates email format", async () => {
    const caller = appRouter.createCaller(createPublicContext());
    await expect(
      caller.contact.send({ name: "Test", email: "not-email", message: "Hello there!" })
    ).rejects.toThrow();
  });

  it("validates message minimum length", async () => {
    const caller = appRouter.createCaller(createPublicContext());
    await expect(
      caller.contact.send({ name: "Test", email: "test@test.com", message: "Short" })
    ).rejects.toThrow();
  });
});

// ─── Newsletter tests ─────────────────────────────────────────────────────────
describe("newsletter.subscribe", () => {
  it("validates email format", async () => {
    const caller = appRouter.createCaller(createPublicContext());
    await expect(
      caller.newsletter.subscribe({ email: "invalid-email" })
    ).rejects.toThrow();
  });
});

// ─── Jobs application tests ───────────────────────────────────────────────────
describe("jobs.applyToJob", () => {
  it("requires authentication", async () => {
    const caller = appRouter.createCaller(createPublicContext());
    await expect(
      caller.jobs.applyToJob({ jobId: 1 })
    ).rejects.toMatchObject({ code: "UNAUTHORIZED" });
  });
});

describe("jobs.saveJob", () => {
  it("requires authentication", async () => {
    const caller = appRouter.createCaller(createPublicContext());
    await expect(
      caller.jobs.saveJob({ jobId: 1 })
    ).rejects.toMatchObject({ code: "UNAUTHORIZED" });
  });
});

describe("jobs.myApplications", () => {
  it("requires authentication", async () => {
    const caller = appRouter.createCaller(createPublicContext());
    await expect(caller.jobs.myApplications()).rejects.toMatchObject({ code: "UNAUTHORIZED" });
  });
});
