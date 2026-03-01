import { useState } from "react";
import { Link, useLocation } from "wouter";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Badge } from "@/components/ui/badge";
import { Card, CardContent } from "@/components/ui/card";
import { trpc } from "@/lib/trpc";
import Navbar from "@/components/Navbar";
import Footer from "@/components/Footer";
import {
  Search, MapPin, Briefcase, Calendar, Award, Users, ArrowRight,
  Building2, Globe, Heart, BookOpen, TrendingUp, Clock, Star,
  ChevronRight, Sparkles, Shield, Zap
} from "lucide-react";

const CAUSE_AREAS = [
  "Education", "Health", "Environment", "Women Empowerment",
  "Child Rights", "Livelihood", "Disability", "Rural Development",
  "Disaster Relief", "Human Rights"
];

const JOB_TYPES = [
  { value: "full_time", label: "Full Time" },
  { value: "part_time", label: "Part Time" },
  { value: "internship", label: "Internship" },
  { value: "volunteer", label: "Volunteer" },
  { value: "fellowship", label: "Fellowship" },
  { value: "contract", label: "Contract" },
];

function formatJobType(type: string) {
  return JOB_TYPES.find(t => t.value === type)?.label ?? type;
}

function JobCard({ job, org }: { job: any; org: any }) {
  return (
    <Link href={`/jobs/${job.slug}`}>
      <div className="job-card bg-white rounded-xl border border-border p-5 cursor-pointer group">
        <div className="flex items-start gap-4">
          <div className="w-12 h-12 rounded-lg bg-primary/10 flex items-center justify-center shrink-0 overflow-hidden">
            {org?.logoUrl ? (
              <img src={org.logoUrl} alt={org.name} className="w-full h-full object-cover" />
            ) : (
              <Building2 className="w-6 h-6 text-primary" />
            )}
          </div>
          <div className="flex-1 min-w-0">
            <h3 className="font-semibold text-foreground group-hover:text-primary transition-colors line-clamp-1">
              {job.title}
            </h3>
            <p className="text-sm text-muted-foreground mt-0.5">{org?.name ?? "Organization"}</p>
            <div className="flex flex-wrap gap-2 mt-3">
              {job.location && (
                <span className="flex items-center gap-1 text-xs text-muted-foreground">
                  <MapPin className="w-3 h-3" />
                  {job.location}
                </span>
              )}
              {job.isRemote && <span className="badge-teal">Remote</span>}
              <span className="badge-amber">{formatJobType(job.jobType)}</span>
              {job.causeArea && <span className="badge-teal">{job.causeArea}</span>}
            </div>
          </div>
          {job.isFeatured && (
            <Star className="w-4 h-4 text-amber-500 shrink-0 fill-amber-500" />
          )}
        </div>
      </div>
    </Link>
  );
}

export default function Home() {
  const [, navigate] = useLocation();
  const [searchQuery, setSearchQuery] = useState("");
  const [searchLocation, setSearchLocation] = useState("");

  const { data: latestJobs } = trpc.jobs.list.useQuery({ limit: 6, offset: 0 });
  const { data: featuredJobs } = trpc.jobs.list.useQuery({ limit: 4, featured: true });
  const { data: latestEvents } = trpc.events.list.useQuery({ limit: 3, offset: 0 });
  const { data: latestGrants } = trpc.grants.list.useQuery({ limit: 3, offset: 0 });
  const { data: featuredOrgs } = trpc.org.list.useQuery({ limit: 6, offset: 0 });

  const handleSearch = (e: React.FormEvent) => {
    e.preventDefault();
    const params = new URLSearchParams();
    if (searchQuery) params.set("q", searchQuery);
    if (searchLocation) params.set("location", searchLocation);
    navigate(`/jobs?${params.toString()}`);
  };

  return (
    <div className="min-h-screen flex flex-col bg-background">
      <Navbar />

      {/* ─── Hero ─────────────────────────────────────────────────────────── */}
      <section className="hero-gradient text-white relative overflow-hidden">
        {/* Decorative circles */}
        <div className="absolute top-0 right-0 w-96 h-96 rounded-full bg-white/5 -translate-y-1/2 translate-x-1/3" />
        <div className="absolute bottom-0 left-0 w-64 h-64 rounded-full bg-white/5 translate-y-1/2 -translate-x-1/3" />

        <div className="container relative py-20 md:py-28">
          <div className="max-w-3xl mx-auto text-center">
            <div className="inline-flex items-center gap-2 bg-white/10 rounded-full px-4 py-1.5 text-sm mb-6">
              <Sparkles className="w-4 h-4 text-amber-300" />
              <span className="text-white/90">India's #1 NGO Job Platform</span>
            </div>
            <h1 className="text-4xl md:text-5xl lg:text-6xl font-bold text-white leading-tight mb-6" style={{ fontFamily: "'Plus Jakarta Sans', sans-serif" }}>
              Find Your Purpose.<br />
              <span className="text-amber-300">Work for Change.</span>
            </h1>
            <p className="text-lg md:text-xl text-white/75 mb-10 max-w-2xl mx-auto">
              Connect with leading NGOs and social sector organizations. Discover jobs, events, and grants that align with your values.
            </p>

            {/* Search Bar */}
            <form onSubmit={handleSearch} className="bg-white rounded-2xl p-2 flex flex-col sm:flex-row gap-2 shadow-2xl max-w-2xl mx-auto">
              <div className="flex items-center gap-2 flex-1 px-3">
                <Search className="w-5 h-5 text-muted-foreground shrink-0" />
                <Input
                  type="text"
                  placeholder="Job title, keyword, or organization..."
                  value={searchQuery}
                  onChange={(e) => setSearchQuery(e.target.value)}
                  className="border-0 shadow-none focus-visible:ring-0 text-foreground placeholder:text-muted-foreground p-0"
                />
              </div>
              <div className="flex items-center gap-2 px-3 border-l border-border sm:w-48">
                <MapPin className="w-5 h-5 text-muted-foreground shrink-0" />
                <Input
                  type="text"
                  placeholder="Location..."
                  value={searchLocation}
                  onChange={(e) => setSearchLocation(e.target.value)}
                  className="border-0 shadow-none focus-visible:ring-0 text-foreground placeholder:text-muted-foreground p-0"
                />
              </div>
              <Button type="submit" className="bg-primary hover:bg-primary/90 text-white px-6 rounded-xl shrink-0">
                Search Jobs
              </Button>
            </form>

            {/* Quick filters */}
            <div className="flex flex-wrap justify-center gap-2 mt-6">
              {["Education", "Health", "Environment", "Women Empowerment", "Internship"].map((tag) => (
                <button
                  key={tag}
                  onClick={() => navigate(`/jobs?causeArea=${tag}`)}
                  className="px-3 py-1 bg-white/15 hover:bg-white/25 rounded-full text-sm text-white/80 hover:text-white transition-colors"
                >
                  {tag}
                </button>
              ))}
            </div>
          </div>
        </div>

        {/* Wave divider */}
        <div className="absolute bottom-0 left-0 right-0">
          <svg viewBox="0 0 1440 60" fill="none" xmlns="http://www.w3.org/2000/svg" className="w-full">
            <path d="M0 60L60 50C120 40 240 20 360 15C480 10 600 20 720 25C840 30 960 30 1080 25C1200 20 1320 10 1380 5L1440 0V60H1380C1320 60 1200 60 1080 60C960 60 840 60 720 60C600 60 480 60 360 60C240 60 120 60 60 60H0Z" fill="oklch(0.98 0.004 200)" />
          </svg>
        </div>
        <div className="h-8" />
      </section>

      {/* ─── Stats ────────────────────────────────────────────────────────── */}
      <section className="py-10 bg-background">
        <div className="container">
          <div className="grid grid-cols-2 md:grid-cols-4 gap-6">
            {[
              { icon: Briefcase, value: "2,500+", label: "Active Jobs" },
              { icon: Building2, value: "800+", label: "NGO Partners" },
              { icon: Users, value: "50,000+", label: "Job Seekers" },
              { icon: Heart, value: "15+", label: "Cause Areas" },
            ].map(({ icon: Icon, value, label }) => (
              <div key={label} className="text-center p-6 rounded-xl bg-white border border-border shadow-sm">
                <div className="w-10 h-10 rounded-full bg-primary/10 flex items-center justify-center mx-auto mb-3">
                  <Icon className="w-5 h-5 text-primary" />
                </div>
                <div className="text-2xl font-bold text-foreground">{value}</div>
                <div className="text-sm text-muted-foreground mt-1">{label}</div>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* ─── Featured Jobs ────────────────────────────────────────────────── */}
      {featuredJobs && featuredJobs.length > 0 && (
        <section className="py-14 bg-background">
          <div className="container">
            <div className="flex items-center justify-between mb-8">
              <div>
                <div className="flex items-center gap-2 mb-2">
                  <Star className="w-5 h-5 text-amber-500 fill-amber-500" />
                  <span className="text-sm font-medium text-amber-600">Featured Opportunities</span>
                </div>
                <h2 className="section-heading">Featured Jobs</h2>
              </div>
              <Button asChild variant="outline" className="hidden sm:flex gap-1.5">
                <Link href="/jobs?featured=true">
                  View All <ArrowRight className="w-4 h-4" />
                </Link>
              </Button>
            </div>
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              {featuredJobs.map(({ job, org }) => (
                <JobCard key={job.id} job={job} org={org} />
              ))}
            </div>
          </div>
        </section>
      )}

      {/* ─── Latest Jobs ──────────────────────────────────────────────────── */}
      <section className="py-14 bg-muted/30">
        <div className="container">
          <div className="flex items-center justify-between mb-8">
            <div>
              <div className="flex items-center gap-2 mb-2">
                <Clock className="w-5 h-5 text-primary" />
                <span className="text-sm font-medium text-primary">Fresh Opportunities</span>
              </div>
              <h2 className="section-heading">Latest Jobs</h2>
              <p className="section-subheading">Newly posted positions from verified NGOs</p>
            </div>
            <Button asChild variant="outline" className="hidden sm:flex gap-1.5">
              <Link href="/jobs">
                Browse All Jobs <ArrowRight className="w-4 h-4" />
              </Link>
            </Button>
          </div>

          {latestJobs && latestJobs.length > 0 ? (
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
              {latestJobs.map(({ job, org }) => (
                <JobCard key={job.id} job={job} org={org} />
              ))}
            </div>
          ) : (
            <div className="text-center py-16 bg-white rounded-xl border border-border">
              <Briefcase className="w-12 h-12 text-muted-foreground mx-auto mb-4" />
              <h3 className="text-lg font-semibold text-foreground mb-2">No jobs posted yet</h3>
              <p className="text-muted-foreground mb-6">Be the first to post a job or check back soon.</p>
              <Button asChild>
                <Link href="/employer/register">Post a Job</Link>
              </Button>
            </div>
          )}

          <div className="text-center mt-8 sm:hidden">
            <Button asChild variant="outline">
              <Link href="/jobs">Browse All Jobs <ArrowRight className="w-4 h-4 ml-1" /></Link>
            </Button>
          </div>
        </div>
      </section>

      {/* ─── Browse by Cause Area ─────────────────────────────────────────── */}
      <section className="py-14 bg-background">
        <div className="container">
          <div className="text-center mb-10">
            <h2 className="section-heading">Browse by Cause Area</h2>
            <p className="section-subheading">Find jobs that match your passion</p>
          </div>
          <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3">
            {CAUSE_AREAS.map((area) => (
              <Link key={area} href={`/jobs?causeArea=${encodeURIComponent(area)}`}>
                <div className="p-4 rounded-xl border border-border bg-white hover:border-primary hover:bg-primary/5 transition-all cursor-pointer text-center group">
                  <div className="w-10 h-10 rounded-full bg-primary/10 group-hover:bg-primary/20 flex items-center justify-center mx-auto mb-2 transition-colors">
                    <Heart className="w-5 h-5 text-primary" />
                  </div>
                  <span className="text-sm font-medium text-foreground group-hover:text-primary transition-colors">{area}</span>
                </div>
              </Link>
            ))}
          </div>
        </div>
      </section>

      {/* ─── Events & Grants ──────────────────────────────────────────────── */}
      <section className="py-14 bg-muted/30">
        <div className="container">
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-10">
            {/* Events */}
            <div>
              <div className="flex items-center justify-between mb-6">
                <div>
                  <div className="flex items-center gap-2 mb-1">
                    <Calendar className="w-5 h-5 text-primary" />
                    <span className="text-sm font-medium text-primary">Upcoming</span>
                  </div>
                  <h2 className="text-2xl font-bold">Events</h2>
                </div>
                <Button asChild variant="outline" size="sm">
                  <Link href="/events">View All <ChevronRight className="w-4 h-4 ml-1" /></Link>
                </Button>
              </div>
              {latestEvents && latestEvents.length > 0 ? (
                <div className="space-y-3">
                  {latestEvents.map((event) => (
                    <Link key={event.id} href={`/events/${event.slug}`}>
                      <div className="bg-white rounded-xl border border-border p-4 hover:border-primary hover:shadow-sm transition-all cursor-pointer">
                        <div className="flex items-start gap-3">
                          <div className="w-12 h-12 rounded-lg bg-primary/10 flex flex-col items-center justify-center shrink-0 text-primary">
                            <span className="text-xs font-bold">
                              {event.eventDate ? new Date(event.eventDate).toLocaleDateString("en", { month: "short" }) : "TBD"}
                            </span>
                            <span className="text-lg font-bold leading-none">
                              {event.eventDate ? new Date(event.eventDate).getDate() : ""}
                            </span>
                          </div>
                          <div>
                            <h4 className="font-semibold text-foreground line-clamp-1">{event.title}</h4>
                            <p className="text-sm text-muted-foreground mt-0.5">
                              {event.isOnline ? "Online" : event.location ?? "Location TBD"}
                            </p>
                          </div>
                        </div>
                      </div>
                    </Link>
                  ))}
                </div>
              ) : (
                <div className="bg-white rounded-xl border border-border p-8 text-center">
                  <Calendar className="w-10 h-10 text-muted-foreground mx-auto mb-3" />
                  <p className="text-muted-foreground">No upcoming events yet.</p>
                </div>
              )}
            </div>

            {/* Grants */}
            <div>
              <div className="flex items-center justify-between mb-6">
                <div>
                  <div className="flex items-center gap-2 mb-1">
                    <Award className="w-5 h-5 text-amber-600" />
                    <span className="text-sm font-medium text-amber-600">Funding</span>
                  </div>
                  <h2 className="text-2xl font-bold">Grants</h2>
                </div>
                <Button asChild variant="outline" size="sm">
                  <Link href="/grants">View All <ChevronRight className="w-4 h-4 ml-1" /></Link>
                </Button>
              </div>
              {latestGrants && latestGrants.length > 0 ? (
                <div className="space-y-3">
                  {latestGrants.map((grant) => (
                    <Link key={grant.id} href={`/grants/${grant.slug}`}>
                      <div className="bg-white rounded-xl border border-border p-4 hover:border-amber-400 hover:shadow-sm transition-all cursor-pointer">
                        <div className="flex items-start gap-3">
                          <div className="w-10 h-10 rounded-lg bg-amber-50 flex items-center justify-center shrink-0">
                            <Award className="w-5 h-5 text-amber-600" />
                          </div>
                          <div className="flex-1 min-w-0">
                            <h4 className="font-semibold text-foreground line-clamp-1">{grant.title}</h4>
                            <div className="flex items-center gap-2 mt-1">
                              {grant.funder && <span className="text-xs text-muted-foreground">{grant.funder}</span>}
                              {grant.amount && <span className="badge-amber">{grant.amount}</span>}
                            </div>
                          </div>
                        </div>
                      </div>
                    </Link>
                  ))}
                </div>
              ) : (
                <div className="bg-white rounded-xl border border-border p-8 text-center">
                  <Award className="w-10 h-10 text-muted-foreground mx-auto mb-3" />
                  <p className="text-muted-foreground">No grants listed yet.</p>
                </div>
              )}
            </div>
          </div>
        </div>
      </section>

      {/* ─── Featured Organizations ───────────────────────────────────────── */}
      {featuredOrgs && featuredOrgs.length > 0 && (
        <section className="py-14 bg-background">
          <div className="container">
            <div className="text-center mb-10">
              <div className="flex items-center justify-center gap-2 mb-2">
                <Shield className="w-5 h-5 text-primary" />
                <span className="text-sm font-medium text-primary">Verified Partners</span>
              </div>
              <h2 className="section-heading">Employer Spotlights</h2>
              <p className="section-subheading">Trusted NGOs and organizations hiring on our platform</p>
            </div>
            <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-4">
              {featuredOrgs.map((org) => (
                <div key={org.id} className="bg-white rounded-xl border border-border p-4 flex flex-col items-center gap-2 hover:border-primary hover:shadow-sm transition-all cursor-pointer text-center">
                  <div className="w-12 h-12 rounded-full bg-primary/10 flex items-center justify-center overflow-hidden">
                    {org.logoUrl ? (
                      <img src={org.logoUrl} alt={org.name} className="w-full h-full object-cover" />
                    ) : (
                      <Building2 className="w-6 h-6 text-primary" />
                    )}
                  </div>
                  <span className="text-xs font-medium text-foreground line-clamp-2">{org.name}</span>
                  {org.city && <span className="text-xs text-muted-foreground">{org.city}</span>}
                </div>
              ))}
            </div>
          </div>
        </section>
      )}

      {/* ─── Why NGO Hiring ───────────────────────────────────────────────── */}
      <section className="py-16 bg-primary text-primary-foreground">
        <div className="container">
          <div className="text-center mb-12">
            <h2 className="text-3xl font-bold text-white mb-3">Why Choose NGO Hiring?</h2>
            <p className="text-white/70 text-lg">Built specifically for the social sector</p>
          </div>
          <div className="grid grid-cols-1 md:grid-cols-3 gap-8">
            {[
              { icon: Shield, title: "Verified Organizations", desc: "Every NGO is verified through official government documents before they can post jobs." },
              { icon: Zap, title: "Fast & Easy Apply", desc: "One-click applications with your saved profile. Track all your applications in one place." },
              { icon: TrendingUp, title: "Career Growth", desc: "Access to jobs, fellowships, grants, and events to advance your social sector career." },
            ].map(({ icon: Icon, title, desc }) => (
              <div key={title} className="text-center">
                <div className="w-14 h-14 rounded-2xl bg-white/15 flex items-center justify-center mx-auto mb-4">
                  <Icon className="w-7 h-7 text-white" />
                </div>
                <h3 className="text-lg font-semibold text-white mb-2">{title}</h3>
                <p className="text-white/65 text-sm leading-relaxed">{desc}</p>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* ─── CTA ──────────────────────────────────────────────────────────── */}
      <section className="py-16 bg-background">
        <div className="container">
          <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div className="bg-primary/5 border border-primary/20 rounded-2xl p-8">
              <BookOpen className="w-10 h-10 text-primary mb-4" />
              <h3 className="text-xl font-bold mb-2">Looking for a Job?</h3>
              <p className="text-muted-foreground mb-6 text-sm">Create your profile, upload your CV, and apply to hundreds of NGO jobs across India.</p>
              <Button asChild className="bg-primary hover:bg-primary/90">
                <Link href="/register">Create Job Seeker Profile <ArrowRight className="w-4 h-4 ml-1" /></Link>
              </Button>
            </div>
            <div className="bg-amber-50 border border-amber-200 rounded-2xl p-8">
              <Building2 className="w-10 h-10 text-amber-600 mb-4" />
              <h3 className="text-xl font-bold mb-2">Hiring for Your NGO?</h3>
              <p className="text-muted-foreground mb-6 text-sm">Register your organization, get verified, and reach thousands of passionate social sector professionals.</p>
              <Button asChild className="bg-amber-500 hover:bg-amber-600 text-white">
                <Link href="/employer/register">Register Your NGO <ArrowRight className="w-4 h-4 ml-1" /></Link>
              </Button>
            </div>
          </div>
        </div>
      </section>

      <Footer />
    </div>
  );
}
