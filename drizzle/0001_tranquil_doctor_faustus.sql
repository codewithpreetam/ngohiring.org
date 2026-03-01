CREATE TABLE `contact_messages` (
	`id` int AUTO_INCREMENT NOT NULL,
	`name` varchar(128) NOT NULL,
	`email` varchar(320) NOT NULL,
	`subject` varchar(255),
	`message` text NOT NULL,
	`isRead` boolean DEFAULT false,
	`createdAt` timestamp NOT NULL DEFAULT (now()),
	CONSTRAINT `contact_messages_id` PRIMARY KEY(`id`)
);
--> statement-breakpoint
CREATE TABLE `events` (
	`id` int AUTO_INCREMENT NOT NULL,
	`title` varchar(255) NOT NULL,
	`slug` varchar(300) NOT NULL,
	`description` text,
	`eventDate` timestamp,
	`endDate` timestamp,
	`location` varchar(255),
	`isOnline` boolean DEFAULT false,
	`registrationUrl` varchar(512),
	`imageUrl` text,
	`imageKey` text,
	`organizerId` int,
	`status` enum('draft','published','cancelled') NOT NULL DEFAULT 'published',
	`createdAt` timestamp NOT NULL DEFAULT (now()),
	`updatedAt` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
	CONSTRAINT `events_id` PRIMARY KEY(`id`),
	CONSTRAINT `events_slug_unique` UNIQUE(`slug`)
);
--> statement-breakpoint
CREATE TABLE `grants` (
	`id` int AUTO_INCREMENT NOT NULL,
	`title` varchar(255) NOT NULL,
	`slug` varchar(300) NOT NULL,
	`description` text,
	`funder` varchar(255),
	`amount` varchar(128),
	`deadline` timestamp,
	`eligibility` text,
	`applicationUrl` varchar(512),
	`causeArea` varchar(128),
	`imageUrl` text,
	`status` enum('draft','published','closed') NOT NULL DEFAULT 'published',
	`createdAt` timestamp NOT NULL DEFAULT (now()),
	`updatedAt` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
	CONSTRAINT `grants_id` PRIMARY KEY(`id`),
	CONSTRAINT `grants_slug_unique` UNIQUE(`slug`)
);
--> statement-breakpoint
CREATE TABLE `job_alerts` (
	`id` int AUTO_INCREMENT NOT NULL,
	`userId` int NOT NULL,
	`email` varchar(320) NOT NULL,
	`keywords` varchar(255),
	`location` varchar(255),
	`jobType` varchar(64),
	`causeArea` varchar(128),
	`isActive` boolean DEFAULT true,
	`createdAt` timestamp NOT NULL DEFAULT (now()),
	CONSTRAINT `job_alerts_id` PRIMARY KEY(`id`)
);
--> statement-breakpoint
CREATE TABLE `job_applications` (
	`id` int AUTO_INCREMENT NOT NULL,
	`jobId` int NOT NULL,
	`userId` int NOT NULL,
	`coverLetter` text,
	`cvUrl` text,
	`cvKey` text,
	`status` enum('applied','shortlisted','rejected','hired') NOT NULL DEFAULT 'applied',
	`appliedAt` timestamp NOT NULL DEFAULT (now()),
	`updatedAt` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
	CONSTRAINT `job_applications_id` PRIMARY KEY(`id`)
);
--> statement-breakpoint
CREATE TABLE `job_seeker_profiles` (
	`id` int AUTO_INCREMENT NOT NULL,
	`userId` int NOT NULL,
	`headline` varchar(255),
	`bio` text,
	`location` varchar(255),
	`phone` varchar(32),
	`skills` text,
	`education` text,
	`experience` text,
	`cvUrl` text,
	`cvKey` text,
	`linkedinUrl` varchar(512),
	`websiteUrl` varchar(512),
	`createdAt` timestamp NOT NULL DEFAULT (now()),
	`updatedAt` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
	CONSTRAINT `job_seeker_profiles_id` PRIMARY KEY(`id`)
);
--> statement-breakpoint
CREATE TABLE `jobs` (
	`id` int AUTO_INCREMENT NOT NULL,
	`organizationId` int NOT NULL,
	`title` varchar(255) NOT NULL,
	`slug` varchar(300) NOT NULL,
	`description` text NOT NULL,
	`requirements` text,
	`responsibilities` text,
	`location` varchar(255),
	`city` varchar(128),
	`state` varchar(128),
	`country` varchar(128) DEFAULT 'India',
	`isRemote` boolean DEFAULT false,
	`jobType` enum('full_time','part_time','contract','internship','volunteer','fellowship') NOT NULL,
	`experienceLevel` enum('entry','mid','senior','director','any') DEFAULT 'any',
	`salaryMin` int,
	`salaryMax` int,
	`salaryCurrency` varchar(8) DEFAULT 'INR',
	`salaryPeriod` enum('monthly','annual','hourly','lump_sum') DEFAULT 'annual',
	`causeArea` varchar(128),
	`applicationDeadline` timestamp,
	`applicationUrl` varchar(512),
	`applicationEmail` varchar(320),
	`status` enum('draft','pending_approval','active','closed','rejected') NOT NULL DEFAULT 'pending_approval',
	`isFeatured` boolean DEFAULT false,
	`viewCount` int DEFAULT 0,
	`createdAt` timestamp NOT NULL DEFAULT (now()),
	`updatedAt` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
	`publishedAt` timestamp,
	CONSTRAINT `jobs_id` PRIMARY KEY(`id`),
	CONSTRAINT `jobs_slug_unique` UNIQUE(`slug`)
);
--> statement-breakpoint
CREATE TABLE `news_articles` (
	`id` int AUTO_INCREMENT NOT NULL,
	`title` varchar(255) NOT NULL,
	`slug` varchar(300) NOT NULL,
	`excerpt` text,
	`content` text,
	`author` varchar(128),
	`imageUrl` text,
	`imageKey` text,
	`category` varchar(64),
	`tags` text,
	`status` enum('draft','published') NOT NULL DEFAULT 'published',
	`publishedAt` timestamp DEFAULT (now()),
	`createdAt` timestamp NOT NULL DEFAULT (now()),
	`updatedAt` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
	CONSTRAINT `news_articles_id` PRIMARY KEY(`id`),
	CONSTRAINT `news_articles_slug_unique` UNIQUE(`slug`)
);
--> statement-breakpoint
CREATE TABLE `newsletter_subscriptions` (
	`id` int AUTO_INCREMENT NOT NULL,
	`email` varchar(320) NOT NULL,
	`isActive` boolean DEFAULT true,
	`subscribedAt` timestamp NOT NULL DEFAULT (now()),
	CONSTRAINT `newsletter_subscriptions_id` PRIMARY KEY(`id`),
	CONSTRAINT `newsletter_subscriptions_email_unique` UNIQUE(`email`)
);
--> statement-breakpoint
CREATE TABLE `organizations` (
	`id` int AUTO_INCREMENT NOT NULL,
	`userId` int NOT NULL,
	`name` varchar(255) NOT NULL,
	`slug` varchar(255) NOT NULL,
	`description` text,
	`website` varchar(512),
	`email` varchar(320),
	`phone` varchar(32),
	`address` text,
	`city` varchar(128),
	`state` varchar(128),
	`country` varchar(128) DEFAULT 'India',
	`logoUrl` text,
	`logoKey` text,
	`causeAreas` text,
	`verificationStatus` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
	`verificationNotes` text,
	`verifiedAt` timestamp,
	`createdAt` timestamp NOT NULL DEFAULT (now()),
	`updatedAt` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
	CONSTRAINT `organizations_id` PRIMARY KEY(`id`),
	CONSTRAINT `organizations_slug_unique` UNIQUE(`slug`)
);
--> statement-breakpoint
CREATE TABLE `saved_jobs` (
	`id` int AUTO_INCREMENT NOT NULL,
	`userId` int NOT NULL,
	`jobId` int NOT NULL,
	`savedAt` timestamp NOT NULL DEFAULT (now()),
	CONSTRAINT `saved_jobs_id` PRIMARY KEY(`id`)
);
--> statement-breakpoint
CREATE TABLE `verification_documents` (
	`id` int AUTO_INCREMENT NOT NULL,
	`organizationId` int NOT NULL,
	`docType` enum('aadhar','pan','ngo_darpan','govt_id','other') NOT NULL,
	`docUrl` text NOT NULL,
	`docKey` text NOT NULL,
	`originalName` varchar(255),
	`uploadedAt` timestamp NOT NULL DEFAULT (now()),
	CONSTRAINT `verification_documents_id` PRIMARY KEY(`id`)
);
--> statement-breakpoint
ALTER TABLE `users` ADD `userType` enum('job_seeker','employer','unset') DEFAULT 'unset' NOT NULL;