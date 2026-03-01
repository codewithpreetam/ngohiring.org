# NGO Hiring - Project TODO

## Core Layout & Navigation
- [x] Global color palette and typography (index.css)
- [x] Top navigation bar with logo, menu items, auth buttons
- [x] Footer with links and newsletter signup
- [x] Responsive mobile navigation (hamburger menu)

## Homepage
- [x] Hero section with job search bar
- [x] Latest Jobs section
- [x] Featured Jobs section
- [x] Employer Spotlights section
- [x] Events & Grants preview sections
- [x] Stats/impact section
- [x] Newsletter subscription section

## Database Schema
- [x] organizations table
- [x] jobs table
- [x] jobApplications table
- [x] savedJobs table
- [x] jobAlerts table
- [x] events table
- [x] grants table
- [x] newsArticles table
- [x] verificationDocuments table
- [x] jobSeekerProfiles table

## Job Listings & Search
- [x] Jobs listing page with filters (location, type, cause area, date)
- [x] Job detail page with Google Job schema structured data
- [x] SEO-friendly job URLs
- [x] Apply to job functionality (cover letter + CV upload)
- [x] Save/bookmark jobs

## User Authentication
- [x] Manus OAuth login integration
- [x] Role selection (Job Seeker vs Organization)
- [x] Auth context and protected routes

## Job Seeker Dashboard
- [x] Profile creation (skills, education, experience)
- [x] CV/resume upload (S3)
- [x] Saved jobs management
- [x] Application tracking
- [x] Job alerts setup

## Employer / Organization Dashboard
- [x] Organization profile creation
- [x] Verification document upload (Aadhar, PAN, NGO Darpan, Govt ID)
- [x] Pending verification state UI
- [x] Post and manage jobs (once approved)
- [x] View and shortlist applicants
- [x] Manage received applications

## Admin Dashboard
- [x] User management table
- [x] Organization approval workflow (view docs, approve/reject)
- [x] Job post approval
- [x] View contact messages
- [x] View newsletter subscribers

## Supporting Pages
- [x] Events listing page
- [x] Grants listing page
- [x] News/Blog listing page
- [x] Contact page with form
- [ ] Event detail page (placeholder)
- [ ] Grant detail page (placeholder)
- [ ] News article detail page (placeholder)
- [ ] About page (placeholder)

## SEO & Performance
- [x] Google Job Posting schema (JSON-LD) on job detail pages
- [x] Meta tags in index.html
- [x] SEO-friendly URLs

## Tests
- [x] Auth logout test (existing)
- [x] NGO Hiring router tests (20 tests passing)
- [x] Auth me tests
- [x] Profile procedure tests
- [x] Organization procedure tests
- [x] Admin role enforcement tests
- [x] Contact validation tests
- [x] Newsletter validation tests
- [x] Job application auth tests


## Application Tracking Enhancement
- [x] Enhanced application status timeline UI with visual indicators
- [x] Filter applications by status (Applied, Shortlisted, Rejected, Hired)
- [x] Sort applications by date, status, or organization
- [x] Application detail modal with cover letter and CV preview
- [x] Status update notifications/badges
- [x] Tests for application tracking features (13 tests passing)
