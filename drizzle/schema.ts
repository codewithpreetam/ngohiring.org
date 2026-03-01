import {
  boolean,
  int,
  mysqlEnum,
  mysqlTable,
  text,
  timestamp,
  varchar,
} from "drizzle-orm/mysql-core";

// ─── Users ───────────────────────────────────────────────────────────────────
export const users = mysqlTable("users", {
  id: int("id").autoincrement().primaryKey(),
  openId: varchar("openId", { length: 64 }).notNull().unique(),
  name: text("name"),
  email: varchar("email", { length: 320 }),
  loginMethod: varchar("loginMethod", { length: 64 }),
  role: mysqlEnum("role", ["user", "admin"]).default("user").notNull(),
  userType: mysqlEnum("userType", ["job_seeker", "employer", "unset"]).default("unset").notNull(),
  createdAt: timestamp("createdAt").defaultNow().notNull(),
  updatedAt: timestamp("updatedAt").defaultNow().onUpdateNow().notNull(),
  lastSignedIn: timestamp("lastSignedIn").defaultNow().notNull(),
});

export type User = typeof users.$inferSelect;
export type InsertUser = typeof users.$inferInsert;

// ─── Job Seeker Profiles ──────────────────────────────────────────────────────
export const jobSeekerProfiles = mysqlTable("job_seeker_profiles", {
  id: int("id").autoincrement().primaryKey(),
  userId: int("userId").notNull(),
  headline: varchar("headline", { length: 255 }),
  bio: text("bio"),
  location: varchar("location", { length: 255 }),
  phone: varchar("phone", { length: 32 }),
  skills: text("skills"), // JSON array string
  education: text("education"), // JSON array string
  experience: text("experience"), // JSON array string
  cvUrl: text("cvUrl"),
  cvKey: text("cvKey"),
  linkedinUrl: varchar("linkedinUrl", { length: 512 }),
  websiteUrl: varchar("websiteUrl", { length: 512 }),
  createdAt: timestamp("createdAt").defaultNow().notNull(),
  updatedAt: timestamp("updatedAt").defaultNow().onUpdateNow().notNull(),
});

export type JobSeekerProfile = typeof jobSeekerProfiles.$inferSelect;

// ─── Organizations ────────────────────────────────────────────────────────────
export const organizations = mysqlTable("organizations", {
  id: int("id").autoincrement().primaryKey(),
  userId: int("userId").notNull(),
  name: varchar("name", { length: 255 }).notNull(),
  slug: varchar("slug", { length: 255 }).notNull().unique(),
  description: text("description"),
  website: varchar("website", { length: 512 }),
  email: varchar("email", { length: 320 }),
  phone: varchar("phone", { length: 32 }),
  address: text("address"),
  city: varchar("city", { length: 128 }),
  state: varchar("state", { length: 128 }),
  country: varchar("country", { length: 128 }).default("India"),
  logoUrl: text("logoUrl"),
  logoKey: text("logoKey"),
  causeAreas: text("causeAreas"), // JSON array
  verificationStatus: mysqlEnum("verificationStatus", ["pending", "approved", "rejected"]).default("pending").notNull(),
  verificationNotes: text("verificationNotes"),
  verifiedAt: timestamp("verifiedAt"),
  createdAt: timestamp("createdAt").defaultNow().notNull(),
  updatedAt: timestamp("updatedAt").defaultNow().onUpdateNow().notNull(),
});

export type Organization = typeof organizations.$inferSelect;

// ─── Verification Documents ───────────────────────────────────────────────────
export const verificationDocuments = mysqlTable("verification_documents", {
  id: int("id").autoincrement().primaryKey(),
  organizationId: int("organizationId").notNull(),
  docType: mysqlEnum("docType", ["aadhar", "pan", "ngo_darpan", "govt_id", "other"]).notNull(),
  docUrl: text("docUrl").notNull(),
  docKey: text("docKey").notNull(),
  originalName: varchar("originalName", { length: 255 }),
  uploadedAt: timestamp("uploadedAt").defaultNow().notNull(),
});

export type VerificationDocument = typeof verificationDocuments.$inferSelect;

// ─── Jobs ─────────────────────────────────────────────────────────────────────
export const jobs = mysqlTable("jobs", {
  id: int("id").autoincrement().primaryKey(),
  organizationId: int("organizationId").notNull(),
  title: varchar("title", { length: 255 }).notNull(),
  slug: varchar("slug", { length: 300 }).notNull().unique(),
  description: text("description").notNull(),
  requirements: text("requirements"),
  responsibilities: text("responsibilities"),
  location: varchar("location", { length: 255 }),
  city: varchar("city", { length: 128 }),
  state: varchar("state", { length: 128 }),
  country: varchar("country", { length: 128 }).default("India"),
  isRemote: boolean("isRemote").default(false),
  jobType: mysqlEnum("jobType", ["full_time", "part_time", "contract", "internship", "volunteer", "fellowship"]).notNull(),
  experienceLevel: mysqlEnum("experienceLevel", ["entry", "mid", "senior", "director", "any"]).default("any"),
  salaryMin: int("salaryMin"),
  salaryMax: int("salaryMax"),
  salaryCurrency: varchar("salaryCurrency", { length: 8 }).default("INR"),
  salaryPeriod: mysqlEnum("salaryPeriod", ["monthly", "annual", "hourly", "lump_sum"]).default("annual"),
  causeArea: varchar("causeArea", { length: 128 }),
  applicationDeadline: timestamp("applicationDeadline"),
  applicationUrl: varchar("applicationUrl", { length: 512 }),
  applicationEmail: varchar("applicationEmail", { length: 320 }),
  status: mysqlEnum("status", ["draft", "pending_approval", "active", "closed", "rejected"]).default("pending_approval").notNull(),
  isFeatured: boolean("isFeatured").default(false),
  viewCount: int("viewCount").default(0),
  createdAt: timestamp("createdAt").defaultNow().notNull(),
  updatedAt: timestamp("updatedAt").defaultNow().onUpdateNow().notNull(),
  publishedAt: timestamp("publishedAt"),
});

export type Job = typeof jobs.$inferSelect;

// ─── Job Applications ─────────────────────────────────────────────────────────
export const jobApplications = mysqlTable("job_applications", {
  id: int("id").autoincrement().primaryKey(),
  jobId: int("jobId").notNull(),
  userId: int("userId").notNull(),
  coverLetter: text("coverLetter"),
  cvUrl: text("cvUrl"),
  cvKey: text("cvKey"),
  status: mysqlEnum("status", ["applied", "shortlisted", "rejected", "hired"]).default("applied").notNull(),
  appliedAt: timestamp("appliedAt").defaultNow().notNull(),
  updatedAt: timestamp("updatedAt").defaultNow().onUpdateNow().notNull(),
});

export type JobApplication = typeof jobApplications.$inferSelect;

// ─── Saved Jobs ───────────────────────────────────────────────────────────────
export const savedJobs = mysqlTable("saved_jobs", {
  id: int("id").autoincrement().primaryKey(),
  userId: int("userId").notNull(),
  jobId: int("jobId").notNull(),
  savedAt: timestamp("savedAt").defaultNow().notNull(),
});

// ─── Job Alerts ───────────────────────────────────────────────────────────────
export const jobAlerts = mysqlTable("job_alerts", {
  id: int("id").autoincrement().primaryKey(),
  userId: int("userId").notNull(),
  email: varchar("email", { length: 320 }).notNull(),
  keywords: varchar("keywords", { length: 255 }),
  location: varchar("location", { length: 255 }),
  jobType: varchar("jobType", { length: 64 }),
  causeArea: varchar("causeArea", { length: 128 }),
  isActive: boolean("isActive").default(true),
  createdAt: timestamp("createdAt").defaultNow().notNull(),
});

// ─── Events ───────────────────────────────────────────────────────────────────
export const events = mysqlTable("events", {
  id: int("id").autoincrement().primaryKey(),
  title: varchar("title", { length: 255 }).notNull(),
  slug: varchar("slug", { length: 300 }).notNull().unique(),
  description: text("description"),
  eventDate: timestamp("eventDate"),
  endDate: timestamp("endDate"),
  location: varchar("location", { length: 255 }),
  isOnline: boolean("isOnline").default(false),
  registrationUrl: varchar("registrationUrl", { length: 512 }),
  imageUrl: text("imageUrl"),
  imageKey: text("imageKey"),
  organizerId: int("organizerId"),
  status: mysqlEnum("status", ["draft", "published", "cancelled"]).default("published").notNull(),
  createdAt: timestamp("createdAt").defaultNow().notNull(),
  updatedAt: timestamp("updatedAt").defaultNow().onUpdateNow().notNull(),
});

export type Event = typeof events.$inferSelect;

// ─── Grants ───────────────────────────────────────────────────────────────────
export const grants = mysqlTable("grants", {
  id: int("id").autoincrement().primaryKey(),
  title: varchar("title", { length: 255 }).notNull(),
  slug: varchar("slug", { length: 300 }).notNull().unique(),
  description: text("description"),
  funder: varchar("funder", { length: 255 }),
  amount: varchar("amount", { length: 128 }),
  deadline: timestamp("deadline"),
  eligibility: text("eligibility"),
  applicationUrl: varchar("applicationUrl", { length: 512 }),
  causeArea: varchar("causeArea", { length: 128 }),
  imageUrl: text("imageUrl"),
  status: mysqlEnum("status", ["draft", "published", "closed"]).default("published").notNull(),
  createdAt: timestamp("createdAt").defaultNow().notNull(),
  updatedAt: timestamp("updatedAt").defaultNow().onUpdateNow().notNull(),
});

export type Grant = typeof grants.$inferSelect;

// ─── News / Blog Articles ─────────────────────────────────────────────────────
export const newsArticles = mysqlTable("news_articles", {
  id: int("id").autoincrement().primaryKey(),
  title: varchar("title", { length: 255 }).notNull(),
  slug: varchar("slug", { length: 300 }).notNull().unique(),
  excerpt: text("excerpt"),
  content: text("content"),
  author: varchar("author", { length: 128 }),
  imageUrl: text("imageUrl"),
  imageKey: text("imageKey"),
  category: varchar("category", { length: 64 }),
  tags: text("tags"), // JSON array
  status: mysqlEnum("status", ["draft", "published"]).default("published").notNull(),
  publishedAt: timestamp("publishedAt").defaultNow(),
  createdAt: timestamp("createdAt").defaultNow().notNull(),
  updatedAt: timestamp("updatedAt").defaultNow().onUpdateNow().notNull(),
});

export type NewsArticle = typeof newsArticles.$inferSelect;

// ─── Newsletter Subscriptions ─────────────────────────────────────────────────
export const newsletterSubscriptions = mysqlTable("newsletter_subscriptions", {
  id: int("id").autoincrement().primaryKey(),
  email: varchar("email", { length: 320 }).notNull().unique(),
  isActive: boolean("isActive").default(true),
  subscribedAt: timestamp("subscribedAt").defaultNow().notNull(),
});

// ─── Contact Messages ─────────────────────────────────────────────────────────
export const contactMessages = mysqlTable("contact_messages", {
  id: int("id").autoincrement().primaryKey(),
  name: varchar("name", { length: 128 }).notNull(),
  email: varchar("email", { length: 320 }).notNull(),
  subject: varchar("subject", { length: 255 }),
  message: text("message").notNull(),
  isRead: boolean("isRead").default(false),
  createdAt: timestamp("createdAt").defaultNow().notNull(),
});
