import { useState } from "react";
import { Link, useParams } from "wouter";
import { Button } from "@/components/ui/button";
import { Badge } from "@/components/ui/badge";
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogDescription } from "@/components/ui/dialog";
import { Textarea } from "@/components/ui/textarea";
import { Label } from "@/components/ui/label";
import { trpc } from "@/lib/trpc";
import { useAuth } from "@/_core/hooks/useAuth";
import { getLoginUrl } from "@/const";
import Navbar from "@/components/Navbar";
import Footer from "@/components/Footer";
import { toast } from "sonner";
import {
  MapPin, Briefcase, Clock, Building2, Globe, Mail, ExternalLink,
  Bookmark, BookmarkCheck, Share2, ArrowLeft, Calendar, DollarSign,
  CheckCircle, AlertCircle, Users
} from "lucide-react";
import { useEffect } from "react";

const JOB_TYPES: Record<string, string> = {
  full_time: "Full Time", part_time: "Part Time", contract: "Contract",
  internship: "Internship", volunteer: "Volunteer", fellowship: "Fellowship"
};

const EXP_LEVELS: Record<string, string> = {
  entry: "Entry Level", mid: "Mid Level", senior: "Senior Level",
  director: "Director", any: "Any Experience"
};

function timeAgo(date: Date | null | undefined) {
  if (!date) return "";
  const diff = Date.now() - new Date(date).getTime();
  const days = Math.floor(diff / 86400000);
  if (days === 0) return "Today";
  if (days === 1) return "Yesterday";
  if (days < 7) return `${days} days ago`;
  return new Date(date).toLocaleDateString("en-IN", { day: "numeric", month: "short", year: "numeric" });
}

export default function JobDetail() {
  const { slug } = useParams<{ slug: string }>();
  const { user, isAuthenticated } = useAuth();
  const [applyOpen, setApplyOpen] = useState(false);
  const [coverLetter, setCoverLetter] = useState("");
  const [cvFile, setCvFile] = useState<File | null>(null);

  const { data, isLoading, error } = trpc.jobs.getBySlug.useQuery({ slug: slug ?? "" }, { enabled: !!slug });
  const utils = trpc.useUtils();

  const saveMutation = trpc.jobs.saveJob.useMutation({
    onSuccess: (res) => {
      toast.success(res.saved ? "Job saved!" : "Job removed from saved.");
      utils.jobs.mySavedJobs.invalidate();
    },
  });

  const applyMutation = trpc.jobs.applyToJob.useMutation({
    onSuccess: () => {
      toast.success("Application submitted successfully!");
      setApplyOpen(false);
      utils.jobs.myApplications.invalidate();
    },
    onError: (err) => toast.error(err.message),
  });

  const { data: savedJobs } = trpc.jobs.mySavedJobs.useQuery(undefined, { enabled: isAuthenticated });
  const isSaved = savedJobs?.some(s => s.job?.slug === slug);

  const handleApply = async () => {
    if (!data) return;
    let cvBase64: string | undefined;
    let cvFileName: string | undefined;
    let cvMimeType: string | undefined;
    if (cvFile) {
      const buffer = await cvFile.arrayBuffer();
      cvBase64 = btoa(Array.from(new Uint8Array(buffer)).map(b => String.fromCharCode(b)).join(""));
      cvFileName = cvFile.name;
      cvMimeType = cvFile.type;
    }
    applyMutation.mutate({
      jobId: data.job.id,
      coverLetter,
      cvBase64,
      cvFileName,
      cvMimeType,
    });
  };

  // Inject Google Job Posting schema
  useEffect(() => {
    if (!data) return;
    const { job, org } = data;
    const schema = {
      "@context": "https://schema.org/",
      "@type": "JobPosting",
      title: job.title,
      description: job.description,
      datePosted: job.publishedAt ? new Date(job.publishedAt).toISOString().split("T")[0] : undefined,
      validThrough: job.applicationDeadline ? new Date(job.applicationDeadline).toISOString().split("T")[0] : undefined,
      employmentType: job.jobType?.toUpperCase().replace("_", "_"),
      hiringOrganization: {
        "@type": "Organization",
        name: org?.name,
        sameAs: org?.website,
      },
      jobLocation: job.isRemote ? undefined : {
        "@type": "Place",
        address: {
          "@type": "PostalAddress",
          addressLocality: job.city ?? job.location,
          addressRegion: job.state,
          addressCountry: job.country ?? "IN",
        },
      },
      jobLocationType: job.isRemote ? "TELECOMMUTE" : undefined,
      baseSalary: job.salaryMin ? {
        "@type": "MonetaryAmount",
        currency: job.salaryCurrency ?? "INR",
        value: {
          "@type": "QuantitativeValue",
          minValue: job.salaryMin,
          maxValue: job.salaryMax,
          unitText: job.salaryPeriod?.toUpperCase() ?? "YEAR",
        },
      } : undefined,
    };
    const script = document.createElement("script");
    script.type = "application/ld+json";
    script.id = "job-schema";
    script.text = JSON.stringify(schema);
    document.head.appendChild(script);
    return () => { document.getElementById("job-schema")?.remove(); };
  }, [data]);

  if (isLoading) {
    return (
      <div className="min-h-screen flex flex-col">
        <Navbar />
        <div className="container py-12 flex-1">
          <div className="max-w-4xl mx-auto animate-pulse space-y-4">
            <div className="h-8 bg-muted rounded w-2/3" />
            <div className="h-4 bg-muted rounded w-1/3" />
            <div className="h-64 bg-muted rounded" />
          </div>
        </div>
        <Footer />
      </div>
    );
  }

  if (error || !data) {
    return (
      <div className="min-h-screen flex flex-col">
        <Navbar />
        <div className="container py-20 flex-1 text-center">
          <AlertCircle className="w-16 h-16 text-muted-foreground mx-auto mb-4" />
          <h2 className="text-2xl font-bold mb-2">Job Not Found</h2>
          <p className="text-muted-foreground mb-6">This job posting may have been removed or expired.</p>
          <Button asChild><Link href="/jobs">Browse All Jobs</Link></Button>
        </div>
        <Footer />
      </div>
    );
  }

  const { job, org } = data;
  const deadline = job.applicationDeadline ? new Date(job.applicationDeadline) : null;
  const isExpired = deadline ? deadline < new Date() : false;

  return (
    <div className="min-h-screen flex flex-col bg-background">
      <Navbar />

      <div className="container py-8 flex-1">
        <div className="max-w-5xl mx-auto">
          {/* Breadcrumb */}
          <div className="flex items-center gap-2 text-sm text-muted-foreground mb-6">
            <Link href="/jobs" className="hover:text-primary flex items-center gap-1">
              <ArrowLeft className="w-4 h-4" /> Jobs
            </Link>
            <span>/</span>
            <span className="text-foreground truncate">{job.title}</span>
          </div>

          <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
            {/* Main Content */}
            <div className="lg:col-span-2 space-y-6">
              {/* Job Header */}
              <div className="bg-white rounded-2xl border border-border p-6">
                <div className="flex items-start gap-4">
                  <div className="w-16 h-16 rounded-xl bg-primary/10 flex items-center justify-center shrink-0 overflow-hidden">
                    {org?.logoUrl ? (
                      <img src={org.logoUrl} alt={org.name ?? ""} className="w-full h-full object-cover" />
                    ) : (
                      <Building2 className="w-8 h-8 text-primary" />
                    )}
                  </div>
                  <div className="flex-1 min-w-0">
                    <h1 className="text-2xl font-bold text-foreground">{job.title}</h1>
                    <p className="text-primary font-medium mt-1">{org?.name}</p>
                    <div className="flex flex-wrap gap-3 mt-3">
                      {job.location && (
                        <span className="flex items-center gap-1.5 text-sm text-muted-foreground">
                          <MapPin className="w-4 h-4" />{job.location}
                        </span>
                      )}
                      {job.isRemote && <Badge variant="secondary" className="bg-primary/10 text-primary border-0">Remote</Badge>}
                      <Badge variant="secondary">{JOB_TYPES[job.jobType] ?? job.jobType}</Badge>
                      {job.causeArea && <Badge variant="outline">{job.causeArea}</Badge>}
                    </div>
                  </div>
                </div>

                <div className="flex flex-wrap gap-4 mt-5 pt-5 border-t border-border text-sm text-muted-foreground">
                  <span className="flex items-center gap-1.5"><Clock className="w-4 h-4" />Posted {timeAgo(job.publishedAt)}</span>
                  {deadline && (
                    <span className={`flex items-center gap-1.5 ${isExpired ? "text-destructive" : ""}`}>
                      <Calendar className="w-4 h-4" />
                      {isExpired ? "Expired" : `Deadline: ${deadline.toLocaleDateString("en-IN", { day: "numeric", month: "short", year: "numeric" })}`}
                    </span>
                  )}
                  {job.salaryMin && (
                    <span className="flex items-center gap-1.5">
                      <DollarSign className="w-4 h-4" />
                      ₹{job.salaryMin.toLocaleString()}{job.salaryMax ? `–₹${job.salaryMax.toLocaleString()}` : "+"} / {job.salaryPeriod ?? "year"}
                    </span>
                  )}
                  {job.experienceLevel && job.experienceLevel !== "any" && (
                    <span className="flex items-center gap-1.5">
                      <Users className="w-4 h-4" />{EXP_LEVELS[job.experienceLevel]}
                    </span>
                  )}
                </div>
              </div>

              {/* Description */}
              <div className="bg-white rounded-2xl border border-border p-6">
                <h2 className="text-lg font-semibold mb-4">Job Description</h2>
                <div className="prose prose-sm max-w-none text-muted-foreground leading-relaxed whitespace-pre-wrap">
                  {job.description}
                </div>
              </div>

              {/* Responsibilities */}
              {job.responsibilities && (
                <div className="bg-white rounded-2xl border border-border p-6">
                  <h2 className="text-lg font-semibold mb-4">Key Responsibilities</h2>
                  <div className="prose prose-sm max-w-none text-muted-foreground leading-relaxed whitespace-pre-wrap">
                    {job.responsibilities}
                  </div>
                </div>
              )}

              {/* Requirements */}
              {job.requirements && (
                <div className="bg-white rounded-2xl border border-border p-6">
                  <h2 className="text-lg font-semibold mb-4">Requirements & Qualifications</h2>
                  <div className="prose prose-sm max-w-none text-muted-foreground leading-relaxed whitespace-pre-wrap">
                    {job.requirements}
                  </div>
                </div>
              )}
            </div>

            {/* Sidebar */}
            <div className="space-y-4">
              {/* Apply Card */}
              <div className="bg-white rounded-2xl border border-border p-6 sticky top-20">
                {isExpired ? (
                  <div className="text-center">
                    <AlertCircle className="w-10 h-10 text-muted-foreground mx-auto mb-2" />
                    <p className="text-sm text-muted-foreground">This job posting has expired.</p>
                  </div>
                ) : (
                  <>
                    {isAuthenticated ? (
                      <Button
                        className="w-full bg-primary hover:bg-primary/90 mb-3"
                        onClick={() => setApplyOpen(true)}
                      >
                        Apply Now
                      </Button>
                    ) : (
                      <Button asChild className="w-full bg-primary hover:bg-primary/90 mb-3">
                        <a href={getLoginUrl()}>Sign In to Apply</a>
                      </Button>
                    )}

                    {job.applicationUrl && (
                      <Button asChild variant="outline" className="w-full mb-3 gap-2">
                        <a href={job.applicationUrl} target="_blank" rel="noopener noreferrer">
                          <ExternalLink className="w-4 h-4" /> Apply on Website
                        </a>
                      </Button>
                    )}

                    {isAuthenticated && (
                      <Button
                        variant="outline"
                        className="w-full gap-2"
                        onClick={() => saveMutation.mutate({ jobId: job.id })}
                        disabled={saveMutation.isPending}
                      >
                        {isSaved ? <BookmarkCheck className="w-4 h-4 text-primary" /> : <Bookmark className="w-4 h-4" />}
                        {isSaved ? "Saved" : "Save Job"}
                      </Button>
                    )}
                  </>
                )}

                <div className="mt-5 pt-5 border-t border-border space-y-3 text-sm">
                  <div className="flex items-center gap-2 text-muted-foreground">
                    <Briefcase className="w-4 h-4 shrink-0" />
                    <span>{JOB_TYPES[job.jobType] ?? job.jobType}</span>
                  </div>
                  {job.location && (
                    <div className="flex items-center gap-2 text-muted-foreground">
                      <MapPin className="w-4 h-4 shrink-0" />
                      <span>{job.location}</span>
                    </div>
                  )}
                  {job.causeArea && (
                    <div className="flex items-center gap-2 text-muted-foreground">
                      <CheckCircle className="w-4 h-4 shrink-0 text-primary" />
                      <span>{job.causeArea}</span>
                    </div>
                  )}
                </div>
              </div>

              {/* Organization Card */}
              {org && (
                <div className="bg-white rounded-2xl border border-border p-6">
                  <h3 className="font-semibold mb-4">About {org.name}</h3>
                  <div className="flex items-center gap-3 mb-3">
                    <div className="w-10 h-10 rounded-lg bg-primary/10 flex items-center justify-center overflow-hidden">
                      {org.logoUrl ? (
                        <img src={org.logoUrl} alt={org.name ?? ""} className="w-full h-full object-cover" />
                      ) : (
                        <Building2 className="w-5 h-5 text-primary" />
                      )}
                    </div>
                    <div>
                      <p className="font-medium text-sm">{org.name}</p>
                      {(org.city || org.state) && (
                        <p className="text-xs text-muted-foreground">{[org.city, org.state].filter(Boolean).join(", ")}</p>
                      )}
                    </div>
                  </div>
                  {org.description && (
                    <p className="text-sm text-muted-foreground line-clamp-3 mb-3">{org.description}</p>
                  )}
                  {org.website && (
                    <a href={org.website} target="_blank" rel="noopener noreferrer" className="flex items-center gap-1.5 text-sm text-primary hover:underline">
                      <Globe className="w-4 h-4" /> Visit Website
                    </a>
                  )}
                </div>
              )}

              {/* Share */}
              <Button
                variant="outline"
                className="w-full gap-2"
                onClick={() => {
                  navigator.clipboard.writeText(window.location.href);
                  toast.success("Link copied to clipboard!");
                }}
              >
                <Share2 className="w-4 h-4" /> Share Job
              </Button>
            </div>
          </div>
        </div>
      </div>

      {/* Apply Dialog */}
      <Dialog open={applyOpen} onOpenChange={setApplyOpen}>
        <DialogContent className="max-w-lg">
          <DialogHeader>
            <DialogTitle>Apply for {job.title}</DialogTitle>
            <DialogDescription>Submit your application to {org?.name}</DialogDescription>
          </DialogHeader>
          <div className="space-y-4 mt-2">
            <div>
              <Label htmlFor="cover-letter">Cover Letter (Optional)</Label>
              <Textarea
                id="cover-letter"
                placeholder="Tell the organization why you're a great fit..."
                value={coverLetter}
                onChange={(e) => setCoverLetter(e.target.value)}
                rows={5}
                className="mt-1.5"
              />
            </div>
            <div>
              <Label htmlFor="cv-upload">Upload CV/Resume (Optional)</Label>
              <input
                id="cv-upload"
                type="file"
                accept=".pdf,.doc,.docx"
                onChange={(e) => setCvFile(e.target.files?.[0] ?? null)}
                className="mt-1.5 block w-full text-sm text-muted-foreground file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary/10 file:text-primary hover:file:bg-primary/20 cursor-pointer"
              />
              <p className="text-xs text-muted-foreground mt-1">PDF, DOC, or DOCX up to 5MB</p>
            </div>
            <div className="flex gap-3 pt-2">
              <Button variant="outline" onClick={() => setApplyOpen(false)} className="flex-1">Cancel</Button>
              <Button
                onClick={handleApply}
                disabled={applyMutation.isPending}
                className="flex-1 bg-primary hover:bg-primary/90"
              >
                {applyMutation.isPending ? "Submitting..." : "Submit Application"}
              </Button>
            </div>
          </div>
        </DialogContent>
      </Dialog>

      <Footer />
    </div>
  );
}
