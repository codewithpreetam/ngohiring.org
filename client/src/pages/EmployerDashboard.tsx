import { useState } from "react";
import { Link } from "wouter";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Textarea } from "@/components/ui/textarea";
import { Label } from "@/components/ui/label";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Badge } from "@/components/ui/badge";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Dialog, DialogContent, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Switch } from "@/components/ui/switch";
import { trpc } from "@/lib/trpc";
import { useAuth } from "@/_core/hooks/useAuth";
import { getLoginUrl } from "@/const";
import Navbar from "@/components/Navbar";
import Footer from "@/components/Footer";
import { toast } from "sonner";
import {
  Building2, Briefcase, Users, Eye, CheckCircle, XCircle,
  PlusCircle, Shield, AlertCircle, Clock, MapPin
} from "lucide-react";

const JOB_TYPES = ["full_time", "part_time", "contract", "internship", "volunteer", "fellowship"];
const JOB_TYPE_LABELS: Record<string, string> = {
  full_time: "Full Time", part_time: "Part Time", contract: "Contract",
  internship: "Internship", volunteer: "Volunteer", fellowship: "Fellowship"
};
const CAUSE_AREAS = ["Education", "Health", "Environment", "Women Empowerment", "Child Rights", "Livelihood", "Disability", "Rural Development", "Disaster Relief", "Human Rights"];

const STATUS_COLORS: Record<string, string> = {
  active: "bg-green-100 text-green-700",
  pending_approval: "bg-amber-100 text-amber-700",
  draft: "bg-gray-100 text-gray-600",
  closed: "bg-red-100 text-red-700",
  rejected: "bg-red-100 text-red-700",
};

const APP_STATUS_COLORS: Record<string, string> = {
  applied: "bg-blue-100 text-blue-700",
  shortlisted: "bg-green-100 text-green-700",
  rejected: "bg-red-100 text-red-700",
  hired: "bg-emerald-100 text-emerald-700",
};

export default function EmployerDashboard() {
  const { user, isAuthenticated, loading } = useAuth();
  const utils = trpc.useUtils();

  const { data: org } = trpc.org.getMine.useQuery(undefined, { enabled: isAuthenticated });
  const { data: myJobs } = trpc.jobs.myJobs.useQuery(undefined, { enabled: isAuthenticated && !!org });

  const [postJobOpen, setPostJobOpen] = useState(false);
  const [viewApplicantsJobId, setViewApplicantsJobId] = useState<number | null>(null);
  const [jobForm, setJobForm] = useState({
    title: "", description: "", requirements: "", responsibilities: "",
    location: "", city: "", state: "", country: "India",
    isRemote: false, jobType: "full_time" as any, experienceLevel: "any" as any,
    salaryMin: undefined as number | undefined, salaryMax: undefined as number | undefined,
    causeArea: "", applicationEmail: "", applicationUrl: "", applicationDeadline: "",
  });

  const { data: applicants } = trpc.jobs.getApplicants.useQuery(
    { jobId: viewApplicantsJobId! },
    { enabled: !!viewApplicantsJobId }
  );

  const createJobMutation = trpc.jobs.create.useMutation({
    onSuccess: () => {
      toast.success("Job submitted for approval!");
      setPostJobOpen(false);
      utils.jobs.myJobs.invalidate();
    },
    onError: (e) => toast.error(e.message),
  });

  const updateStatusMutation = trpc.jobs.updateApplicationStatus.useMutation({
    onSuccess: () => { toast.success("Status updated!"); utils.jobs.getApplicants.invalidate(); },
  });

  if (loading) return <div className="min-h-screen flex items-center justify-center"><div className="animate-spin w-8 h-8 border-2 border-primary border-t-transparent rounded-full" /></div>;

  if (!isAuthenticated) {
    return (
      <div className="min-h-screen flex flex-col">
        <Navbar />
        <div className="flex-1 flex items-center justify-center">
          <div className="text-center max-w-md px-4">
            <Building2 className="w-16 h-16 text-muted-foreground mx-auto mb-4" />
            <h2 className="text-2xl font-bold mb-2">Sign In Required</h2>
            <Button asChild className="bg-primary hover:bg-primary/90"><a href={getLoginUrl()}>Sign In</a></Button>
          </div>
        </div>
        <Footer />
      </div>
    );
  }

  if (!org) {
    return (
      <div className="min-h-screen flex flex-col">
        <Navbar />
        <div className="flex-1 flex items-center justify-center p-4">
          <Card className="max-w-md w-full">
            <CardContent className="pt-8 pb-8 text-center">
              <Building2 className="w-16 h-16 text-muted-foreground mx-auto mb-4" />
              <h2 className="text-xl font-bold mb-2">No Organization Found</h2>
              <p className="text-muted-foreground mb-6">Register your NGO to start posting jobs.</p>
              <Button asChild className="bg-primary hover:bg-primary/90"><Link href="/employer/register">Register Your NGO</Link></Button>
            </CardContent>
          </Card>
        </div>
        <Footer />
      </div>
    );
  }

  if (org.verificationStatus !== "approved") {
    return (
      <div className="min-h-screen flex flex-col">
        <Navbar />
        <div className="flex-1 flex items-center justify-center p-4">
          <Card className="max-w-md w-full">
            <CardContent className="pt-8 pb-8 text-center">
              {org.verificationStatus === "pending" ? (
                <>
                  <Shield className="w-16 h-16 text-amber-500 mx-auto mb-4" />
                  <h2 className="text-xl font-bold mb-2">Verification Pending</h2>
                  <p className="text-muted-foreground">Your organization is under review. You'll be able to post jobs once approved.</p>
                </>
              ) : (
                <>
                  <AlertCircle className="w-16 h-16 text-destructive mx-auto mb-4" />
                  <h2 className="text-xl font-bold mb-2">Verification Rejected</h2>
                  <p className="text-muted-foreground">{org.verificationNotes ?? "Please contact support."}</p>
                </>
              )}
            </CardContent>
          </Card>
        </div>
        <Footer />
      </div>
    );
  }

  return (
    <div className="min-h-screen flex flex-col bg-background">
      <Navbar />

      <div className="bg-primary/5 border-b border-border py-6">
        <div className="container">
          <div className="flex items-center justify-between">
            <div className="flex items-center gap-4">
              <div className="w-14 h-14 rounded-xl bg-primary/20 flex items-center justify-center">
                <Building2 className="w-7 h-7 text-primary" />
              </div>
              <div>
                <h1 className="text-2xl font-bold">{org.name}</h1>
                <div className="flex items-center gap-2 mt-1">
                  <CheckCircle className="w-4 h-4 text-green-500" />
                  <span className="text-sm text-green-600 font-medium">Verified Organization</span>
                </div>
              </div>
            </div>
            <Button onClick={() => setPostJobOpen(true)} className="bg-primary hover:bg-primary/90 gap-2">
              <PlusCircle className="w-4 h-4" /> Post a Job
            </Button>
          </div>
          <div className="grid grid-cols-3 gap-4 mt-6 max-w-sm">
            <div className="bg-white rounded-xl border border-border p-4 text-center">
              <div className="text-2xl font-bold text-primary">{myJobs?.length ?? 0}</div>
              <div className="text-xs text-muted-foreground mt-1">Total Jobs</div>
            </div>
            <div className="bg-white rounded-xl border border-border p-4 text-center">
              <div className="text-2xl font-bold text-green-600">{myJobs?.filter(j => j.status === "active").length ?? 0}</div>
              <div className="text-xs text-muted-foreground mt-1">Active</div>
            </div>
            <div className="bg-white rounded-xl border border-border p-4 text-center">
              <div className="text-2xl font-bold text-amber-600">{myJobs?.filter(j => j.status === "pending_approval").length ?? 0}</div>
              <div className="text-xs text-muted-foreground mt-1">Pending</div>
            </div>
          </div>
        </div>
      </div>

      <div className="container py-8 flex-1">
        <Tabs defaultValue="jobs">
          <TabsList className="mb-6">
            <TabsTrigger value="jobs" className="gap-2"><Briefcase className="w-4 h-4" />My Jobs</TabsTrigger>
            <TabsTrigger value="org" className="gap-2"><Building2 className="w-4 h-4" />Organization</TabsTrigger>
          </TabsList>

          <TabsContent value="jobs">
            {myJobs && myJobs.length > 0 ? (
              <div className="space-y-4">
                {myJobs.map((job) => (
                  <div key={job.id} className="bg-white rounded-xl border border-border p-5">
                    <div className="flex items-start justify-between gap-4">
                      <div className="flex-1 min-w-0">
                        <div className="flex items-center gap-3 flex-wrap">
                          <h3 className="font-semibold">{job.title}</h3>
                          <span className={`text-xs font-medium px-2.5 py-1 rounded-full ${STATUS_COLORS[job.status]}`}>
                            {job.status.replace("_", " ").replace(/\b\w/g, c => c.toUpperCase())}
                          </span>
                        </div>
                        <div className="flex flex-wrap gap-3 mt-2 text-xs text-muted-foreground">
                          {job.location && <span className="flex items-center gap-1"><MapPin className="w-3 h-3" />{job.location}</span>}
                          <span>{JOB_TYPE_LABELS[job.jobType]}</span>
                          <span className="flex items-center gap-1"><Clock className="w-3 h-3" />{new Date(job.createdAt).toLocaleDateString("en-IN")}</span>
                          <span className="flex items-center gap-1"><Eye className="w-3 h-3" />{job.viewCount ?? 0} views</span>
                        </div>
                      </div>
                      <div className="flex gap-2 shrink-0">
                        <Button size="sm" variant="outline" asChild>
                          <Link href={`/jobs/${job.slug}`}>View</Link>
                        </Button>
                        <Button
                          size="sm"
                          variant="outline"
                          className="gap-1.5"
                          onClick={() => setViewApplicantsJobId(job.id)}
                        >
                          <Users className="w-4 h-4" /> Applicants
                        </Button>
                      </div>
                    </div>
                  </div>
                ))}
              </div>
            ) : (
              <div className="text-center py-16 bg-white rounded-xl border border-border">
                <Briefcase className="w-12 h-12 text-muted-foreground mx-auto mb-4" />
                <h3 className="text-lg font-semibold mb-2">No jobs posted yet</h3>
                <p className="text-muted-foreground mb-6">Post your first job to start receiving applications.</p>
                <Button onClick={() => setPostJobOpen(true)} className="bg-primary hover:bg-primary/90 gap-2">
                  <PlusCircle className="w-4 h-4" /> Post a Job
                </Button>
              </div>
            )}
          </TabsContent>

          <TabsContent value="org">
            <Card className="max-w-2xl">
              <CardHeader><CardTitle>Organization Profile</CardTitle></CardHeader>
              <CardContent className="space-y-3">
                <div className="grid grid-cols-2 gap-4 text-sm">
                  <div><span className="text-muted-foreground">Name:</span> <span className="font-medium">{org.name}</span></div>
                  <div><span className="text-muted-foreground">Status:</span> <Badge className="bg-green-100 text-green-700 border-0">Verified</Badge></div>
                  {org.website && <div><span className="text-muted-foreground">Website:</span> <a href={org.website} className="text-primary hover:underline">{org.website}</a></div>}
                  {org.email && <div><span className="text-muted-foreground">Email:</span> <span>{org.email}</span></div>}
                  {org.city && <div><span className="text-muted-foreground">City:</span> <span>{org.city}</span></div>}
                  {org.state && <div><span className="text-muted-foreground">State:</span> <span>{org.state}</span></div>}
                </div>
                {org.description && (
                  <div className="pt-3 border-t border-border">
                    <p className="text-sm text-muted-foreground">{org.description}</p>
                  </div>
                )}
              </CardContent>
            </Card>
          </TabsContent>
        </Tabs>
      </div>

      {/* Post Job Dialog */}
      <Dialog open={postJobOpen} onOpenChange={setPostJobOpen}>
        <DialogContent className="max-w-2xl max-h-[90vh] overflow-y-auto">
          <DialogHeader>
            <DialogTitle>Post a New Job</DialogTitle>
          </DialogHeader>
          <div className="space-y-4 mt-2">
            <div>
              <Label>Job Title *</Label>
              <Input placeholder="e.g., Program Manager - Education" value={jobForm.title} onChange={(e) => setJobForm({ ...jobForm, title: e.target.value })} className="mt-1.5" />
            </div>
            <div>
              <Label>Job Description *</Label>
              <Textarea placeholder="Describe the role, responsibilities, and impact..." value={jobForm.description} onChange={(e) => setJobForm({ ...jobForm, description: e.target.value })} rows={5} className="mt-1.5" />
            </div>
            <div>
              <Label>Requirements</Label>
              <Textarea placeholder="Education, experience, skills required..." value={jobForm.requirements} onChange={(e) => setJobForm({ ...jobForm, requirements: e.target.value })} rows={3} className="mt-1.5" />
            </div>
            <div className="grid grid-cols-2 gap-4">
              <div>
                <Label>Job Type *</Label>
                <Select value={jobForm.jobType} onValueChange={(v) => setJobForm({ ...jobForm, jobType: v as any })}>
                  <SelectTrigger className="mt-1.5"><SelectValue /></SelectTrigger>
                  <SelectContent>
                    {JOB_TYPES.map(t => <SelectItem key={t} value={t}>{JOB_TYPE_LABELS[t]}</SelectItem>)}
                  </SelectContent>
                </Select>
              </div>
              <div>
                <Label>Cause Area</Label>
                <Select value={jobForm.causeArea} onValueChange={(v) => setJobForm({ ...jobForm, causeArea: v })}>
                  <SelectTrigger className="mt-1.5"><SelectValue placeholder="Select..." /></SelectTrigger>
                  <SelectContent>
                    {CAUSE_AREAS.map(c => <SelectItem key={c} value={c}>{c}</SelectItem>)}
                  </SelectContent>
                </Select>
              </div>
            </div>
            <div className="grid grid-cols-2 gap-4">
              <div>
                <Label>Location</Label>
                <Input placeholder="New Delhi, India" value={jobForm.location} onChange={(e) => setJobForm({ ...jobForm, location: e.target.value })} className="mt-1.5" />
              </div>
              <div>
                <Label>Application Deadline</Label>
                <Input type="date" value={jobForm.applicationDeadline} onChange={(e) => setJobForm({ ...jobForm, applicationDeadline: e.target.value })} className="mt-1.5" />
              </div>
            </div>
            <div className="grid grid-cols-2 gap-4">
              <div>
                <Label>Min Salary (₹/year)</Label>
                <Input type="number" placeholder="e.g., 300000" value={jobForm.salaryMin ?? ""} onChange={(e) => setJobForm({ ...jobForm, salaryMin: e.target.value ? Number(e.target.value) : undefined })} className="mt-1.5" />
              </div>
              <div>
                <Label>Max Salary (₹/year)</Label>
                <Input type="number" placeholder="e.g., 600000" value={jobForm.salaryMax ?? ""} onChange={(e) => setJobForm({ ...jobForm, salaryMax: e.target.value ? Number(e.target.value) : undefined })} className="mt-1.5" />
              </div>
            </div>
            <div>
              <Label>Application Email</Label>
              <Input type="email" placeholder="careers@yourorg.org" value={jobForm.applicationEmail} onChange={(e) => setJobForm({ ...jobForm, applicationEmail: e.target.value })} className="mt-1.5" />
            </div>
            <div className="flex items-center gap-3">
              <Switch checked={jobForm.isRemote} onCheckedChange={(v) => setJobForm({ ...jobForm, isRemote: v })} />
              <Label>Remote / Work from Home</Label>
            </div>
            <div className="flex gap-3 pt-2">
              <Button variant="outline" onClick={() => setPostJobOpen(false)} className="flex-1">Cancel</Button>
              <Button
                onClick={() => createJobMutation.mutate(jobForm)}
                disabled={createJobMutation.isPending}
                className="flex-1 bg-primary hover:bg-primary/90"
              >
                {createJobMutation.isPending ? "Submitting..." : "Submit for Approval"}
              </Button>
            </div>
          </div>
        </DialogContent>
      </Dialog>

      {/* Applicants Dialog */}
      <Dialog open={!!viewApplicantsJobId} onOpenChange={() => setViewApplicantsJobId(null)}>
        <DialogContent className="max-w-2xl max-h-[90vh] overflow-y-auto">
          <DialogHeader>
            <DialogTitle>Applicants</DialogTitle>
          </DialogHeader>
          {applicants && applicants.length > 0 ? (
            <div className="space-y-3 mt-2">
              {applicants.map(({ application, user: applicant }) => (
                <div key={application.id} className="border border-border rounded-xl p-4">
                  <div className="flex items-start justify-between gap-3">
                    <div>
                      <p className="font-medium">{applicant?.name ?? "Applicant"}</p>
                      <p className="text-sm text-muted-foreground">{applicant?.email}</p>
                      <p className="text-xs text-muted-foreground mt-1">Applied {new Date(application.appliedAt).toLocaleDateString("en-IN")}</p>
                      {application.coverLetter && (
                        <p className="text-sm text-muted-foreground mt-2 line-clamp-2">{application.coverLetter}</p>
                      )}
                    </div>
                    <div className="flex flex-col items-end gap-2 shrink-0">
                      <span className={`text-xs font-medium px-2.5 py-1 rounded-full ${APP_STATUS_COLORS[application.status]}`}>
                        {application.status.charAt(0).toUpperCase() + application.status.slice(1)}
                      </span>
                      {application.cvUrl && (
                        <a href={application.cvUrl} target="_blank" rel="noopener noreferrer">
                          <Button size="sm" variant="outline">View CV</Button>
                        </a>
                      )}
                      <Select
                        value={application.status}
                        onValueChange={(v) => updateStatusMutation.mutate({ applicationId: application.id, status: v as any })}
                      >
                        <SelectTrigger className="w-32 h-8 text-xs"><SelectValue /></SelectTrigger>
                        <SelectContent>
                          <SelectItem value="applied">Applied</SelectItem>
                          <SelectItem value="shortlisted">Shortlist</SelectItem>
                          <SelectItem value="rejected">Reject</SelectItem>
                          <SelectItem value="hired">Hire</SelectItem>
                        </SelectContent>
                      </Select>
                    </div>
                  </div>
                </div>
              ))}
            </div>
          ) : (
            <div className="text-center py-10">
              <Users className="w-12 h-12 text-muted-foreground mx-auto mb-3" />
              <p className="text-muted-foreground">No applications yet.</p>
            </div>
          )}
        </DialogContent>
      </Dialog>

      <Footer />
    </div>
  );
}
