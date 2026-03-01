import { useState, useEffect } from "react";
import { Link, useLocation, useSearch } from "wouter";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Badge } from "@/components/ui/badge";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { trpc } from "@/lib/trpc";
import Navbar from "@/components/Navbar";
import Footer from "@/components/Footer";
import { Search, MapPin, Building2, Clock, Star, Filter, X, Briefcase, ChevronLeft, ChevronRight } from "lucide-react";

const JOB_TYPES = [
  { value: "full_time", label: "Full Time" },
  { value: "part_time", label: "Part Time" },
  { value: "contract", label: "Contract" },
  { value: "internship", label: "Internship" },
  { value: "volunteer", label: "Volunteer" },
  { value: "fellowship", label: "Fellowship" },
];

const CAUSE_AREAS = [
  "Education", "Health", "Environment", "Women Empowerment",
  "Child Rights", "Livelihood", "Disability", "Rural Development",
  "Disaster Relief", "Human Rights"
];

function formatJobType(type: string) {
  return JOB_TYPES.find(t => t.value === type)?.label ?? type;
}

function timeAgo(date: Date | null | undefined) {
  if (!date) return "";
  const now = Date.now();
  const diff = now - new Date(date).getTime();
  const days = Math.floor(diff / 86400000);
  if (days === 0) return "Today";
  if (days === 1) return "Yesterday";
  if (days < 7) return `${days} days ago`;
  if (days < 30) return `${Math.floor(days / 7)} weeks ago`;
  return `${Math.floor(days / 30)} months ago`;
}

const PAGE_SIZE = 12;

export default function Jobs() {
  const searchStr = useSearch();
  const params = new URLSearchParams(searchStr);

  const [search, setSearch] = useState(params.get("q") ?? "");
  const [location, setLocation] = useState(params.get("location") ?? "");
  const [jobType, setJobType] = useState(params.get("jobType") ?? "");
  const [causeArea, setCauseArea] = useState(params.get("causeArea") ?? "");
  const [page, setPage] = useState(0);
  const [showFilters, setShowFilters] = useState(false);

  const { data: jobs, isLoading } = trpc.jobs.list.useQuery({
    limit: PAGE_SIZE,
    offset: page * PAGE_SIZE,
    search: search || undefined,
    location: location || undefined,
    jobType: jobType || undefined,
    causeArea: causeArea || undefined,
  });

  const hasFilters = search || location || jobType || causeArea;

  const clearFilters = () => {
    setSearch("");
    setLocation("");
    setJobType("");
    setCauseArea("");
    setPage(0);
  };

  return (
    <div className="min-h-screen flex flex-col bg-background">
      <Navbar />

      {/* Header */}
      <div className="bg-primary/5 border-b border-border py-8">
        <div className="container">
          <h1 className="text-3xl font-bold text-foreground mb-2">NGO Jobs</h1>
          <p className="text-muted-foreground">Find meaningful work with verified NGOs and social sector organizations</p>

          {/* Search Bar */}
          <div className="flex flex-col sm:flex-row gap-3 mt-6 max-w-3xl">
            <div className="flex items-center gap-2 flex-1 bg-white border border-border rounded-lg px-3">
              <Search className="w-4 h-4 text-muted-foreground shrink-0" />
              <Input
                placeholder="Search jobs..."
                value={search}
                onChange={(e) => { setSearch(e.target.value); setPage(0); }}
                className="border-0 shadow-none focus-visible:ring-0 p-0"
              />
            </div>
            <div className="flex items-center gap-2 bg-white border border-border rounded-lg px-3 sm:w-48">
              <MapPin className="w-4 h-4 text-muted-foreground shrink-0" />
              <Input
                placeholder="Location..."
                value={location}
                onChange={(e) => { setLocation(e.target.value); setPage(0); }}
                className="border-0 shadow-none focus-visible:ring-0 p-0"
              />
            </div>
            <Button
              variant="outline"
              className="gap-2"
              onClick={() => setShowFilters(!showFilters)}
            >
              <Filter className="w-4 h-4" />
              Filters
              {hasFilters && <span className="w-2 h-2 rounded-full bg-primary" />}
            </Button>
          </div>

          {/* Advanced Filters */}
          {showFilters && (
            <div className="flex flex-wrap gap-3 mt-4 max-w-3xl">
              <Select value={jobType} onValueChange={(v) => { setJobType(v === "all" ? "" : v); setPage(0); }}>
                <SelectTrigger className="w-40 bg-white">
                  <SelectValue placeholder="Job Type" />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="all">All Types</SelectItem>
                  {JOB_TYPES.map(t => <SelectItem key={t.value} value={t.value}>{t.label}</SelectItem>)}
                </SelectContent>
              </Select>
              <Select value={causeArea} onValueChange={(v) => { setCauseArea(v === "all" ? "" : v); setPage(0); }}>
                <SelectTrigger className="w-48 bg-white">
                  <SelectValue placeholder="Cause Area" />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="all">All Causes</SelectItem>
                  {CAUSE_AREAS.map(c => <SelectItem key={c} value={c}>{c}</SelectItem>)}
                </SelectContent>
              </Select>
              {hasFilters && (
                <Button variant="ghost" size="sm" onClick={clearFilters} className="gap-1.5 text-muted-foreground">
                  <X className="w-4 h-4" /> Clear Filters
                </Button>
              )}
            </div>
          )}
        </div>
      </div>

      <div className="container py-8 flex-1">
        {/* Active filters */}
        {hasFilters && (
          <div className="flex flex-wrap gap-2 mb-6">
            {search && <Badge variant="secondary" className="gap-1.5">{search} <button onClick={() => setSearch("")}><X className="w-3 h-3" /></button></Badge>}
            {location && <Badge variant="secondary" className="gap-1.5">{location} <button onClick={() => setLocation("")}><X className="w-3 h-3" /></button></Badge>}
            {jobType && <Badge variant="secondary" className="gap-1.5">{formatJobType(jobType)} <button onClick={() => setJobType("")}><X className="w-3 h-3" /></button></Badge>}
            {causeArea && <Badge variant="secondary" className="gap-1.5">{causeArea} <button onClick={() => setCauseArea("")}><X className="w-3 h-3" /></button></Badge>}
          </div>
        )}

        {isLoading ? (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            {Array.from({ length: 6 }).map((_, i) => (
              <div key={i} className="bg-white rounded-xl border border-border p-5 animate-pulse">
                <div className="flex gap-4">
                  <div className="w-12 h-12 rounded-lg bg-muted" />
                  <div className="flex-1 space-y-2">
                    <div className="h-4 bg-muted rounded w-3/4" />
                    <div className="h-3 bg-muted rounded w-1/2" />
                    <div className="h-3 bg-muted rounded w-2/3" />
                  </div>
                </div>
              </div>
            ))}
          </div>
        ) : jobs && jobs.length > 0 ? (
          <>
            <p className="text-sm text-muted-foreground mb-4">
              Showing {page * PAGE_SIZE + 1}–{page * PAGE_SIZE + jobs.length} results
            </p>
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
              {jobs.map(({ job, org }) => (
                <Link key={job.id} href={`/jobs/${job.slug}`}>
                  <div className="job-card bg-white rounded-xl border border-border p-5 cursor-pointer group h-full">
                    <div className="flex items-start gap-4">
                      <div className="w-12 h-12 rounded-lg bg-primary/10 flex items-center justify-center shrink-0 overflow-hidden">
                        {org?.logoUrl ? (
                          <img src={org.logoUrl} alt={org.name ?? ""} className="w-full h-full object-cover" />
                        ) : (
                          <Building2 className="w-6 h-6 text-primary" />
                        )}
                      </div>
                      <div className="flex-1 min-w-0">
                        <h3 className="font-semibold text-foreground group-hover:text-primary transition-colors line-clamp-2">
                          {job.title}
                        </h3>
                        <p className="text-sm text-muted-foreground mt-0.5 truncate">{org?.name ?? "Organization"}</p>
                        <div className="flex flex-wrap gap-2 mt-3">
                          {job.location && (
                            <span className="flex items-center gap-1 text-xs text-muted-foreground">
                              <MapPin className="w-3 h-3" />{job.location}
                            </span>
                          )}
                          {job.isRemote && <span className="badge-teal">Remote</span>}
                          <span className="badge-amber">{formatJobType(job.jobType)}</span>
                          {job.causeArea && <span className="badge-teal">{job.causeArea}</span>}
                        </div>
                        <div className="flex items-center justify-between mt-3">
                          <span className="flex items-center gap-1 text-xs text-muted-foreground">
                            <Clock className="w-3 h-3" />{timeAgo(job.publishedAt)}
                          </span>
                          {job.isFeatured && <Star className="w-4 h-4 text-amber-500 fill-amber-500" />}
                        </div>
                      </div>
                    </div>
                  </div>
                </Link>
              ))}
            </div>

            {/* Pagination */}
            <div className="flex items-center justify-center gap-3 mt-10">
              <Button variant="outline" size="sm" onClick={() => setPage(p => Math.max(0, p - 1))} disabled={page === 0}>
                <ChevronLeft className="w-4 h-4" />
              </Button>
              <span className="text-sm text-muted-foreground">Page {page + 1}</span>
              <Button variant="outline" size="sm" onClick={() => setPage(p => p + 1)} disabled={jobs.length < PAGE_SIZE}>
                <ChevronRight className="w-4 h-4" />
              </Button>
            </div>
          </>
        ) : (
          <div className="text-center py-20">
            <Briefcase className="w-16 h-16 text-muted-foreground mx-auto mb-4" />
            <h3 className="text-xl font-semibold mb-2">No jobs found</h3>
            <p className="text-muted-foreground mb-6">
              {hasFilters ? "Try adjusting your search filters." : "No jobs have been posted yet."}
            </p>
            {hasFilters && <Button onClick={clearFilters}>Clear Filters</Button>}
          </div>
        )}
      </div>

      <Footer />
    </div>
  );
}
