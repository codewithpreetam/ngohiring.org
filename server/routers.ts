import { COOKIE_NAME } from "@shared/const";
import { getSessionCookieOptions } from "./_core/cookies";
import { systemRouter } from "./_core/systemRouter";
import { publicProcedure, protectedProcedure, router } from "./_core/trpc";
import { TRPCError } from "@trpc/server";
import { z } from "zod/v4";
import { getDb } from "./db";
import {
  users, organizations, verificationDocuments, jobs, jobApplications,
  savedJobs, jobAlerts, events, grants, newsArticles, newsletterSubscriptions,
  contactMessages, jobSeekerProfiles
} from "../drizzle/schema";
import { eq, desc, and, like, or, sql, inArray } from "drizzle-orm";
import { storagePut } from "./storage";
import { nanoid } from "nanoid";

// ─── Helpers ──────────────────────────────────────────────────────────────────
function slugify(text: string) {
  return text
    .toLowerCase()
    .replace(/[^a-z0-9\s-]/g, "")
    .replace(/\s+/g, "-")
    .replace(/-+/g, "-")
    .trim()
    .slice(0, 200);
}

const adminProcedure = protectedProcedure.use(({ ctx, next }) => {
  if (ctx.user.role !== "admin") {
    throw new TRPCError({ code: "FORBIDDEN", message: "Admin access required" });
  }
  return next({ ctx });
});

// ─── App Router ───────────────────────────────────────────────────────────────
export const appRouter = router({
  system: systemRouter,

  auth: router({
    me: publicProcedure.query(opts => opts.ctx.user),
    logout: publicProcedure.mutation(({ ctx }) => {
      const cookieOptions = getSessionCookieOptions(ctx.req);
      ctx.res.clearCookie(COOKIE_NAME, { ...cookieOptions, maxAge: -1 });
      return { success: true } as const;
    }),
    setUserType: protectedProcedure
      .input(z.object({ userType: z.enum(["job_seeker", "employer"]) }))
      .mutation(async ({ ctx, input }) => {
        const db = await getDb();
        if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
        await db.update(users).set({ userType: input.userType }).where(eq(users.id, ctx.user.id));
        return { success: true };
      }),
  }),

  // ─── Job Seeker Profile ────────────────────────────────────────────────────
  profile: router({
    get: protectedProcedure.query(async ({ ctx }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      const [profile] = await db.select().from(jobSeekerProfiles).where(eq(jobSeekerProfiles.userId, ctx.user.id)).limit(1);
      return profile ?? null;
    }),
    upsert: protectedProcedure
      .input(z.object({
        headline: z.string().max(255).optional(),
        bio: z.string().optional(),
        location: z.string().max(255).optional(),
        phone: z.string().max(32).optional(),
        skills: z.array(z.string()).optional(),
        education: z.array(z.object({ institution: z.string(), degree: z.string(), year: z.string().optional() })).optional(),
        experience: z.array(z.object({ company: z.string(), role: z.string(), duration: z.string().optional(), description: z.string().optional() })).optional(),
        linkedinUrl: z.string().url().optional().or(z.literal("")),
        websiteUrl: z.string().url().optional().or(z.literal("")),
      }))
      .mutation(async ({ ctx, input }) => {
        const db = await getDb();
        if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
        const values = {
          userId: ctx.user.id,
          headline: input.headline,
          bio: input.bio,
          location: input.location,
          phone: input.phone,
          skills: input.skills ? JSON.stringify(input.skills) : undefined,
          education: input.education ? JSON.stringify(input.education) : undefined,
          experience: input.experience ? JSON.stringify(input.experience) : undefined,
          linkedinUrl: input.linkedinUrl,
          websiteUrl: input.websiteUrl,
        };
        await db.insert(jobSeekerProfiles).values(values).onDuplicateKeyUpdate({ set: values });
        return { success: true };
      }),
    uploadCv: protectedProcedure
      .input(z.object({ fileName: z.string(), fileBase64: z.string(), mimeType: z.string() }))
      .mutation(async ({ ctx, input }) => {
        const db = await getDb();
        if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
        const buffer = Buffer.from(input.fileBase64, "base64");
        const key = `cvs/${ctx.user.id}-${nanoid(8)}-${input.fileName}`;
        const { url } = await storagePut(key, buffer, input.mimeType);
        await db.update(jobSeekerProfiles).set({ cvUrl: url, cvKey: key }).where(eq(jobSeekerProfiles.userId, ctx.user.id));
        return { url };
      }),
  }),

  // ─── Organizations ─────────────────────────────────────────────────────────
  org: router({
    getMine: protectedProcedure.query(async ({ ctx }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      const [org] = await db.select().from(organizations).where(eq(organizations.userId, ctx.user.id)).limit(1);
      return org ?? null;
    }),
    getById: publicProcedure.input(z.object({ id: z.number() })).query(async ({ input }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      const [org] = await db.select().from(organizations).where(eq(organizations.id, input.id)).limit(1);
      return org ?? null;
    }),
    list: publicProcedure.input(z.object({ limit: z.number().default(12), offset: z.number().default(0) })).query(async ({ input }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      return db.select().from(organizations).where(eq(organizations.verificationStatus, "approved")).limit(input.limit).offset(input.offset).orderBy(desc(organizations.createdAt));
    }),
    create: protectedProcedure
      .input(z.object({
        name: z.string().min(2).max(255),
        description: z.string().optional(),
        website: z.string().url().optional().or(z.literal("")),
        email: z.string().email().optional(),
        phone: z.string().max(32).optional(),
        address: z.string().optional(),
        city: z.string().max(128).optional(),
        state: z.string().max(128).optional(),
        country: z.string().max(128).default("India"),
        causeAreas: z.array(z.string()).optional(),
      }))
      .mutation(async ({ ctx, input }) => {
        const db = await getDb();
        if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
        const slug = slugify(input.name) + "-" + nanoid(6);
        await db.insert(organizations).values({
          userId: ctx.user.id,
          name: input.name,
          slug,
          description: input.description,
          website: input.website,
          email: input.email,
          phone: input.phone,
          address: input.address,
          city: input.city,
          state: input.state,
          country: input.country,
          causeAreas: input.causeAreas ? JSON.stringify(input.causeAreas) : undefined,
          verificationStatus: "pending",
        });
        await db.update(users).set({ userType: "employer" }).where(eq(users.id, ctx.user.id));
        return { success: true };
      }),
    uploadDoc: protectedProcedure
      .input(z.object({
        organizationId: z.number(),
        docType: z.enum(["aadhar", "pan", "ngo_darpan", "govt_id", "other"]),
        fileName: z.string(),
        fileBase64: z.string(),
        mimeType: z.string(),
      }))
      .mutation(async ({ ctx, input }) => {
        const db = await getDb();
        if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
        // Verify ownership
        const [org] = await db.select().from(organizations).where(and(eq(organizations.id, input.organizationId), eq(organizations.userId, ctx.user.id))).limit(1);
        if (!org) throw new TRPCError({ code: "FORBIDDEN" });
        const buffer = Buffer.from(input.fileBase64, "base64");
        const key = `verification-docs/${ctx.user.id}-${nanoid(8)}-${input.fileName}`;
        const { url } = await storagePut(key, buffer, input.mimeType);
        await db.insert(verificationDocuments).values({
          organizationId: input.organizationId,
          docType: input.docType,
          docUrl: url,
          docKey: key,
          originalName: input.fileName,
        });
        return { url };
      }),
    getDocs: protectedProcedure.input(z.object({ organizationId: z.number() })).query(async ({ ctx, input }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      const [org] = await db.select().from(organizations).where(and(eq(organizations.id, input.organizationId), eq(organizations.userId, ctx.user.id))).limit(1);
      if (!org && ctx.user.role !== "admin") throw new TRPCError({ code: "FORBIDDEN" });
      return db.select().from(verificationDocuments).where(eq(verificationDocuments.organizationId, input.organizationId));
    }),
  }),

  // ─── Jobs ──────────────────────────────────────────────────────────────────
  jobs: router({
    list: publicProcedure
      .input(z.object({
        limit: z.number().default(12),
        offset: z.number().default(0),
        search: z.string().optional(),
        location: z.string().optional(),
        jobType: z.string().optional(),
        causeArea: z.string().optional(),
        featured: z.boolean().optional(),
      }))
      .query(async ({ input }) => {
        const db = await getDb();
        if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
        const conditions = [eq(jobs.status, "active")];
        if (input.search) conditions.push(like(jobs.title, `%${input.search}%`));
        if (input.location) conditions.push(like(jobs.location, `%${input.location}%`));
        if (input.jobType) conditions.push(eq(jobs.jobType, input.jobType as any));
        if (input.causeArea) conditions.push(eq(jobs.causeArea, input.causeArea));
        if (input.featured) conditions.push(eq(jobs.isFeatured, true));
        const rows = await db.select({
          job: jobs,
          org: { id: organizations.id, name: organizations.name, logoUrl: organizations.logoUrl, city: organizations.city, verificationStatus: organizations.verificationStatus },
        })
          .from(jobs)
          .leftJoin(organizations, eq(jobs.organizationId, organizations.id))
          .where(and(...conditions))
          .orderBy(desc(jobs.publishedAt))
          .limit(input.limit)
          .offset(input.offset);
        return rows;
      }),
    getBySlug: publicProcedure.input(z.object({ slug: z.string() })).query(async ({ input }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      const [row] = await db.select({
        job: jobs,
        org: { id: organizations.id, name: organizations.name, logoUrl: organizations.logoUrl, city: organizations.city, state: organizations.state, website: organizations.website, description: organizations.description },
      })
        .from(jobs)
        .leftJoin(organizations, eq(jobs.organizationId, organizations.id))
        .where(eq(jobs.slug, input.slug))
        .limit(1);
      if (!row) throw new TRPCError({ code: "NOT_FOUND" });
      // Increment view count
      await db.update(jobs).set({ viewCount: sql`${jobs.viewCount} + 1` }).where(eq(jobs.slug, input.slug));
      return row;
    }),
    create: protectedProcedure
      .input(z.object({
        title: z.string().min(3).max(255),
        description: z.string().min(20),
        requirements: z.string().optional(),
        responsibilities: z.string().optional(),
        location: z.string().optional(),
        city: z.string().optional(),
        state: z.string().optional(),
        country: z.string().default("India"),
        isRemote: z.boolean().default(false),
        jobType: z.enum(["full_time", "part_time", "contract", "internship", "volunteer", "fellowship"]),
        experienceLevel: z.enum(["entry", "mid", "senior", "director", "any"]).default("any"),
        salaryMin: z.number().optional(),
        salaryMax: z.number().optional(),
        causeArea: z.string().optional(),
        applicationDeadline: z.string().optional(),
        applicationEmail: z.string().email().optional().or(z.literal("")),
        applicationUrl: z.string().url().optional().or(z.literal("")),
      }))
      .mutation(async ({ ctx, input }) => {
        const db = await getDb();
        if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
        const [org] = await db.select().from(organizations).where(and(eq(organizations.userId, ctx.user.id), eq(organizations.verificationStatus, "approved"))).limit(1);
        if (!org && ctx.user.role !== "admin") throw new TRPCError({ code: "FORBIDDEN", message: "Your organization must be verified before posting jobs." });
        const slug = slugify(input.title) + "-" + nanoid(6);
        const status = ctx.user.role === "admin" ? "active" : "pending_approval";
        await db.insert(jobs).values({
          ...input,
          organizationId: org?.id ?? 0,
          slug,
          status,
          applicationDeadline: input.applicationDeadline ? new Date(input.applicationDeadline) : undefined,
          publishedAt: status === "active" ? new Date() : undefined,
        });
        return { success: true, slug };
      }),
    myJobs: protectedProcedure.query(async ({ ctx }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      const [org] = await db.select().from(organizations).where(eq(organizations.userId, ctx.user.id)).limit(1);
      if (!org) return [];
      return db.select().from(jobs).where(eq(jobs.organizationId, org.id)).orderBy(desc(jobs.createdAt));
    }),
    applyToJob: protectedProcedure
      .input(z.object({
        jobId: z.number(),
        coverLetter: z.string().optional(),
        cvBase64: z.string().optional(),
        cvFileName: z.string().optional(),
        cvMimeType: z.string().optional(),
      }))
      .mutation(async ({ ctx, input }) => {
        const db = await getDb();
        if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
        // Check duplicate
        const [existing] = await db.select().from(jobApplications).where(and(eq(jobApplications.jobId, input.jobId), eq(jobApplications.userId, ctx.user.id))).limit(1);
        if (existing) throw new TRPCError({ code: "CONFLICT", message: "You have already applied for this job." });
        let cvUrl: string | undefined;
        let cvKey: string | undefined;
        if (input.cvBase64 && input.cvFileName) {
          const buffer = Buffer.from(input.cvBase64, "base64");
          const key = `applications/${ctx.user.id}-${nanoid(8)}-${input.cvFileName}`;
          const result = await storagePut(key, buffer, input.cvMimeType ?? "application/pdf");
          cvUrl = result.url;
          cvKey = key;
        }
        await db.insert(jobApplications).values({
          jobId: input.jobId,
          userId: ctx.user.id,
          coverLetter: input.coverLetter,
          cvUrl,
          cvKey,
          status: "applied",
        });
        return { success: true };
      }),
    myApplications: protectedProcedure.query(async ({ ctx }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      const rows = await db.select({
        application: jobApplications,
        job: { id: jobs.id, title: jobs.title, slug: jobs.slug, location: jobs.location, jobType: jobs.jobType },
        org: { name: organizations.name, logoUrl: organizations.logoUrl },
      })
        .from(jobApplications)
        .leftJoin(jobs, eq(jobApplications.jobId, jobs.id))
        .leftJoin(organizations, eq(jobs.organizationId, organizations.id))
        .where(eq(jobApplications.userId, ctx.user.id))
        .orderBy(desc(jobApplications.appliedAt));
      return rows;
    }),
    saveJob: protectedProcedure.input(z.object({ jobId: z.number() })).mutation(async ({ ctx, input }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      const [existing] = await db.select().from(savedJobs).where(and(eq(savedJobs.userId, ctx.user.id), eq(savedJobs.jobId, input.jobId))).limit(1);
      if (existing) {
        await db.delete(savedJobs).where(and(eq(savedJobs.userId, ctx.user.id), eq(savedJobs.jobId, input.jobId)));
        return { saved: false };
      }
      await db.insert(savedJobs).values({ userId: ctx.user.id, jobId: input.jobId });
      return { saved: true };
    }),
    mySavedJobs: protectedProcedure.query(async ({ ctx }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      return db.select({
        saved: savedJobs,
        job: { id: jobs.id, title: jobs.title, slug: jobs.slug, location: jobs.location, jobType: jobs.jobType, city: jobs.city },
        org: { name: organizations.name, logoUrl: organizations.logoUrl },
      })
        .from(savedJobs)
        .leftJoin(jobs, eq(savedJobs.jobId, jobs.id))
        .leftJoin(organizations, eq(jobs.organizationId, organizations.id))
        .where(eq(savedJobs.userId, ctx.user.id))
        .orderBy(desc(savedJobs.savedAt));
    }),
    getApplicants: protectedProcedure.input(z.object({ jobId: z.number() })).query(async ({ ctx, input }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      const [job] = await db.select().from(jobs).where(eq(jobs.id, input.jobId)).limit(1);
      if (!job) throw new TRPCError({ code: "NOT_FOUND" });
      const [org] = await db.select().from(organizations).where(and(eq(organizations.id, job.organizationId), eq(organizations.userId, ctx.user.id))).limit(1);
      if (!org && ctx.user.role !== "admin") throw new TRPCError({ code: "FORBIDDEN" });
      return db.select({
        application: jobApplications,
        user: { id: users.id, name: users.name, email: users.email },
      })
        .from(jobApplications)
        .leftJoin(users, eq(jobApplications.userId, users.id))
        .where(eq(jobApplications.jobId, input.jobId))
        .orderBy(desc(jobApplications.appliedAt));
    }),
    updateApplicationStatus: protectedProcedure
      .input(z.object({ applicationId: z.number(), status: z.enum(["applied", "shortlisted", "rejected", "hired"]) }))
      .mutation(async ({ ctx, input }) => {
        const db = await getDb();
        if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
        await db.update(jobApplications).set({ status: input.status }).where(eq(jobApplications.id, input.applicationId));
        return { success: true };
      }),
    createAlert: protectedProcedure
      .input(z.object({ email: z.string().email(), keywords: z.string().optional(), location: z.string().optional(), jobType: z.string().optional(), causeArea: z.string().optional() }))
      .mutation(async ({ ctx, input }) => {
        const db = await getDb();
        if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
        await db.insert(jobAlerts).values({ userId: ctx.user.id, ...input });
        return { success: true };
      }),
  }),

  // ─── Events ────────────────────────────────────────────────────────────────
  events: router({
    list: publicProcedure.input(z.object({ limit: z.number().default(12), offset: z.number().default(0) })).query(async ({ input }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      return db.select().from(events).where(eq(events.status, "published")).orderBy(desc(events.eventDate)).limit(input.limit).offset(input.offset);
    }),
    getBySlug: publicProcedure.input(z.object({ slug: z.string() })).query(async ({ input }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      const [event] = await db.select().from(events).where(eq(events.slug, input.slug)).limit(1);
      if (!event) throw new TRPCError({ code: "NOT_FOUND" });
      return event;
    }),
    create: adminProcedure
      .input(z.object({
        title: z.string().min(3),
        description: z.string().optional(),
        eventDate: z.string(),
        endDate: z.string().optional(),
        location: z.string().optional(),
        isOnline: z.boolean().default(false),
        registrationUrl: z.string().url().optional().or(z.literal("")),
      }))
      .mutation(async ({ input }) => {
        const db = await getDb();
        if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
        const slug = slugify(input.title) + "-" + nanoid(6);
        await db.insert(events).values({
          ...input,
          slug,
          eventDate: new Date(input.eventDate),
          endDate: input.endDate ? new Date(input.endDate) : undefined,
        });
        return { success: true };
      }),
  }),

  // ─── Grants ────────────────────────────────────────────────────────────────
  grants: router({
    list: publicProcedure.input(z.object({ limit: z.number().default(12), offset: z.number().default(0) })).query(async ({ input }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      return db.select().from(grants).where(eq(grants.status, "published")).orderBy(desc(grants.createdAt)).limit(input.limit).offset(input.offset);
    }),
    getBySlug: publicProcedure.input(z.object({ slug: z.string() })).query(async ({ input }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      const [grant] = await db.select().from(grants).where(eq(grants.slug, input.slug)).limit(1);
      if (!grant) throw new TRPCError({ code: "NOT_FOUND" });
      return grant;
    }),
    create: adminProcedure
      .input(z.object({
        title: z.string().min(3),
        description: z.string().optional(),
        funder: z.string().optional(),
        amount: z.string().optional(),
        deadline: z.string().optional(),
        eligibility: z.string().optional(),
        applicationUrl: z.string().url().optional().or(z.literal("")),
        causeArea: z.string().optional(),
      }))
      .mutation(async ({ input }) => {
        const db = await getDb();
        if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
        const slug = slugify(input.title) + "-" + nanoid(6);
        await db.insert(grants).values({
          ...input,
          slug,
          deadline: input.deadline ? new Date(input.deadline) : undefined,
        });
        return { success: true };
      }),
  }),

  // ─── News ──────────────────────────────────────────────────────────────────
  news: router({
    list: publicProcedure.input(z.object({ limit: z.number().default(12), offset: z.number().default(0), category: z.string().optional() })).query(async ({ input }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      const conditions = [eq(newsArticles.status, "published")];
      if (input.category) conditions.push(eq(newsArticles.category, input.category));
      return db.select().from(newsArticles).where(and(...conditions)).orderBy(desc(newsArticles.publishedAt)).limit(input.limit).offset(input.offset);
    }),
    getBySlug: publicProcedure.input(z.object({ slug: z.string() })).query(async ({ input }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      const [article] = await db.select().from(newsArticles).where(eq(newsArticles.slug, input.slug)).limit(1);
      if (!article) throw new TRPCError({ code: "NOT_FOUND" });
      return article;
    }),
    create: adminProcedure
      .input(z.object({
        title: z.string().min(3),
        excerpt: z.string().optional(),
        content: z.string().optional(),
        author: z.string().optional(),
        category: z.string().optional(),
        tags: z.array(z.string()).optional(),
      }))
      .mutation(async ({ input }) => {
        const db = await getDb();
        if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
        const slug = slugify(input.title) + "-" + nanoid(6);
        await db.insert(newsArticles).values({
          ...input,
          slug,
          tags: input.tags ? JSON.stringify(input.tags) : undefined,
        });
        return { success: true };
      }),
  }),

  // ─── Newsletter ────────────────────────────────────────────────────────────
  newsletter: router({
    subscribe: publicProcedure.input(z.object({ email: z.string().email() })).mutation(async ({ input }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      await db.insert(newsletterSubscriptions).values({ email: input.email }).onDuplicateKeyUpdate({ set: { isActive: true } });
      return { success: true };
    }),
  }),

  // ─── Contact ───────────────────────────────────────────────────────────────
  contact: router({
    send: publicProcedure
      .input(z.object({
        name: z.string().min(2).max(128),
        email: z.string().email(),
        subject: z.string().max(255).optional(),
        message: z.string().min(10),
      }))
      .mutation(async ({ input }) => {
        const db = await getDb();
        if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
        await db.insert(contactMessages).values(input);
        return { success: true };
      }),
  }),

  // ─── Admin ─────────────────────────────────────────────────────────────────
  admin: router({
    stats: adminProcedure.query(async () => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      const [totalUsers] = await db.select({ count: sql<number>`count(*)` }).from(users);
      const [totalJobs] = await db.select({ count: sql<number>`count(*)` }).from(jobs).where(eq(jobs.status, "active"));
      const [pendingOrgs] = await db.select({ count: sql<number>`count(*)` }).from(organizations).where(eq(organizations.verificationStatus, "pending"));
      const [pendingJobs] = await db.select({ count: sql<number>`count(*)` }).from(jobs).where(eq(jobs.status, "pending_approval"));
      return {
        totalUsers: Number(totalUsers?.count ?? 0),
        totalJobs: Number(totalJobs?.count ?? 0),
        pendingOrgs: Number(pendingOrgs?.count ?? 0),
        pendingJobs: Number(pendingJobs?.count ?? 0),
      };
    }),
    listUsers: adminProcedure.input(z.object({ limit: z.number().default(20), offset: z.number().default(0) })).query(async ({ input }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      return db.select().from(users).orderBy(desc(users.createdAt)).limit(input.limit).offset(input.offset);
    }),
    listOrgs: adminProcedure.input(z.object({ status: z.enum(["pending", "approved", "rejected", "all"]).default("all") })).query(async ({ input }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      if (input.status === "all") return db.select().from(organizations).orderBy(desc(organizations.createdAt));
      return db.select().from(organizations).where(eq(organizations.verificationStatus, input.status)).orderBy(desc(organizations.createdAt));
    }),
    approveOrg: adminProcedure.input(z.object({ orgId: z.number(), approve: z.boolean(), notes: z.string().optional() })).mutation(async ({ input }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      await db.update(organizations).set({
        verificationStatus: input.approve ? "approved" : "rejected",
        verificationNotes: input.notes,
        verifiedAt: input.approve ? new Date() : undefined,
      }).where(eq(organizations.id, input.orgId));
      return { success: true };
    }),
    listPendingJobs: adminProcedure.query(async () => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      return db.select({
        job: jobs,
        org: { name: organizations.name },
      }).from(jobs).leftJoin(organizations, eq(jobs.organizationId, organizations.id)).where(eq(jobs.status, "pending_approval")).orderBy(desc(jobs.createdAt));
    }),
    approveJob: adminProcedure.input(z.object({ jobId: z.number(), approve: z.boolean() })).mutation(async ({ input }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      await db.update(jobs).set({
        status: input.approve ? "active" : "rejected",
        publishedAt: input.approve ? new Date() : undefined,
      }).where(eq(jobs.id, input.jobId));
      return { success: true };
    }),
    getOrgDocs: adminProcedure.input(z.object({ orgId: z.number() })).query(async ({ input }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      return db.select().from(verificationDocuments).where(eq(verificationDocuments.organizationId, input.orgId));
    }),
    listMessages: adminProcedure.query(async () => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      return db.select().from(contactMessages).orderBy(desc(contactMessages.createdAt)).limit(50);
    }),
    listSubscribers: adminProcedure.query(async () => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      return db.select().from(newsletterSubscriptions).where(eq(newsletterSubscriptions.isActive, true)).orderBy(desc(newsletterSubscriptions.subscribedAt));
    }),
    featureJob: adminProcedure.input(z.object({ jobId: z.number(), featured: z.boolean() })).mutation(async ({ input }) => {
      const db = await getDb();
      if (!db) throw new TRPCError({ code: "INTERNAL_SERVER_ERROR" });
      await db.update(jobs).set({ isFeatured: input.featured }).where(eq(jobs.id, input.jobId));
      return { success: true };
    }),
  }),
});

export type AppRouter = typeof appRouter;
