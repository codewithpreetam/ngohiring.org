import { useState } from "react";
import { Link } from "wouter";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Textarea } from "@/components/ui/textarea";
import { Label } from "@/components/ui/label";
import { Badge } from "@/components/ui/badge";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { trpc } from "@/lib/trpc";
import { useAuth } from "@/_core/hooks/useAuth";
import { getLoginUrl } from "@/const";
import Navbar from "@/components/Navbar";
import Footer from "@/components/Footer";
import { toast } from "sonner";
import {
  User, Briefcase, Bookmark, Bell, Upload, MapPin, Clock,
  Building2, CheckCircle, XCircle, Eye, FileText, Plus, X
} from "lucide-react";

const STATUS_COLORS: Record<string, string> = {
  applied: "bg-blue-100 text-blue-700",
  shortlisted: "bg-green-100 text-green-700",
  rejected: "bg-red-100 text-red-700",
  hired: "bg-emerald-100 text-emerald-700",
};

const JOB_TYPES: Record<string, string> = {
  full_time: "Full Time", part_time: "Part Time", contract: "Contract",
  internship: "Internship", volunteer: "Volunteer", fellowship: "Fellowship"
};

export default function Dashboard() {
  const { user, isAuthenticated, loading } = useAuth();
  const utils = trpc.useUtils();

  const { data: profile } = trpc.profile.get.useQuery(undefined, { enabled: isAuthenticated });
  const { data: applications } = trpc.jobs.myApplications.useQuery(undefined, { enabled: isAuthenticated });
  const { data: savedJobs } = trpc.jobs.mySavedJobs.useQuery(undefined, { enabled: isAuthenticated });

  const [skills, setSkills] = useState<string[]>([]);
  const [skillInput, setSkillInput] = useState("");
  const [profileForm, setProfileForm] = useState({ headline: "", bio: "", location: "", phone: "", linkedinUrl: "", websiteUrl: "" });
  const [cvFile, setCvFile] = useState<File | null>(null);
  const [alertForm, setAlertForm] = useState({ email: user?.email ?? "", keywords: "", location: "", jobType: "", causeArea: "" });

  const profileMutation = trpc.profile.upsert.useMutation({
    onSuccess: () => { toast.success("Profile updated!"); utils.profile.get.invalidate(); },
    onError: (e) => toast.error(e.message),
  });

  const cvMutation = trpc.profile.uploadCv.useMutation({
    onSuccess: () => { toast.success("CV uploaded!"); utils.profile.get.invalidate(); },
    onError: (e) => toast.error(e.message),
  });

  const alertMutation = trpc.jobs.createAlert.useMutation({
    onSuccess: () => toast.success("Job alert created!"),
    onError: (e) => toast.error(e.message),
  });

  const saveMutation = trpc.jobs.saveJob.useMutation({
    onSuccess: () => utils.jobs.mySavedJobs.invalidate(),
  });

  const handleProfileSave = () => {
    profileMutation.mutate({ ...profileForm, skills });
  };

  const handleCvUpload = async () => {
    if (!cvFile) return;
    const buffer = await cvFile.arrayBuffer();
    const base64 = btoa(Array.from(new Uint8Array(buffer)).map(b => String.fromCharCode(b)).join(""));
    cvMutation.mutate({ fileName: cvFile.name, fileBase64: base64, mimeType: cvFile.type });
  };

  const addSkill = () => {
    if (skillInput.trim() && !skills.includes(skillInput.trim())) {
      setSkills([...skills, skillInput.trim()]);
      setSkillInput("");
    }
  };

  if (loading) return <div className="min-h-screen flex items-center justify-center"><div className="animate-spin w-8 h-8 border-2 border-primary border-t-transparent rounded-full" /></div>;

  if (!isAuthenticated) {
    return (
      <div className="min-h-screen flex flex-col">
        <Navbar />
        <div className="flex-1 flex items-center justify-center">
          <div className="text-center max-w-md px-4">
            <User className="w-16 h-16 text-muted-foreground mx-auto mb-4" />
            <h2 className="text-2xl font-bold mb-2">Sign In Required</h2>
            <p className="text-muted-foreground mb-6">Please sign in to access your dashboard.</p>
            <Button asChild className="bg-primary hover:bg-primary/90"><a href={getLoginUrl()}>Sign In</a></Button>
          </div>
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
          <div className="flex items-center gap-4">
            <div className="w-14 h-14 rounded-full bg-primary/20 flex items-center justify-center text-primary font-bold text-xl">
              {user?.name?.charAt(0)?.toUpperCase() ?? "U"}
            </div>
            <div>
              <h1 className="text-2xl font-bold">Welcome, {user?.name?.split(" ")[0]}!</h1>
              <p className="text-muted-foreground text-sm">Job Seeker Dashboard</p>
            </div>
          </div>
          <div className="grid grid-cols-3 gap-4 mt-6 max-w-lg">
            <div className="bg-white rounded-xl border border-border p-4 text-center">
              <div className="text-2xl font-bold text-primary">{applications?.length ?? 0}</div>
              <div className="text-xs text-muted-foreground mt-1">Applications</div>
            </div>
            <div className="bg-white rounded-xl border border-border p-4 text-center">
              <div className="text-2xl font-bold text-primary">{savedJobs?.length ?? 0}</div>
              <div className="text-xs text-muted-foreground mt-1">Saved Jobs</div>
            </div>
            <div className="bg-white rounded-xl border border-border p-4 text-center">
              <div className="text-2xl font-bold text-primary">
                {applications?.filter(a => a.application.status === "shortlisted").length ?? 0}
              </div>
              <div className="text-xs text-muted-foreground mt-1">Shortlisted</div>
            </div>
          </div>
        </div>
      </div>

      <div className="container py-8 flex-1">
        <Tabs defaultValue="profile">
          <TabsList className="mb-6">
            <TabsTrigger value="profile" className="gap-2"><User className="w-4 h-4" />Profile</TabsTrigger>
            <TabsTrigger value="applications" className="gap-2"><Briefcase className="w-4 h-4" />Applications</TabsTrigger>
            <TabsTrigger value="saved" className="gap-2"><Bookmark className="w-4 h-4" />Saved Jobs</TabsTrigger>
            <TabsTrigger value="alerts" className="gap-2"><Bell className="w-4 h-4" />Job Alerts</TabsTrigger>
          </TabsList>

          {/* Profile Tab */}
          <TabsContent value="profile">
            <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
              <div className="lg:col-span-2 space-y-6">
                <Card>
                  <CardHeader><CardTitle>Personal Information</CardTitle></CardHeader>
                  <CardContent className="space-y-4">
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                      <div>
                        <Label>Full Name</Label>
                        <Input value={user?.name ?? ""} disabled className="mt-1.5 bg-muted" />
                      </div>
                      <div>
                        <Label>Email</Label>
                        <Input value={user?.email ?? ""} disabled className="mt-1.5 bg-muted" />
                      </div>
                    </div>
                    <div>
                      <Label>Professional Headline</Label>
                      <Input
                        placeholder="e.g., Program Manager | Education & Child Rights"
                        value={profileForm.headline}
                        onChange={(e) => setProfileForm({ ...profileForm, headline: e.target.value })}
                        className="mt-1.5"
                      />
                    </div>
                    <div>
                      <Label>Bio / About Me</Label>
                      <Textarea
                        placeholder="Tell organizations about yourself..."
                        value={profileForm.bio}
                        onChange={(e) => setProfileForm({ ...profileForm, bio: e.target.value })}
                        rows={4}
                        className="mt-1.5"
                      />
                    </div>
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                      <div>
                        <Label>Location</Label>
                        <Input
                          placeholder="City, State"
                          value={profileForm.location}
                          onChange={(e) => setProfileForm({ ...profileForm, location: e.target.value })}
                          className="mt-1.5"
                        />
                      </div>
                      <div>
                        <Label>Phone</Label>
                        <Input
                          placeholder="+91 XXXXX XXXXX"
                          value={profileForm.phone}
                          onChange={(e) => setProfileForm({ ...profileForm, phone: e.target.value })}
                          className="mt-1.5"
                        />
                      </div>
                    </div>
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                      <div>
                        <Label>LinkedIn URL</Label>
                        <Input
                          placeholder="https://linkedin.com/in/..."
                          value={profileForm.linkedinUrl}
                          onChange={(e) => setProfileForm({ ...profileForm, linkedinUrl: e.target.value })}
                          className="mt-1.5"
                        />
                      </div>
                      <div>
                        <Label>Personal Website</Label>
                        <Input
                          placeholder="https://yourwebsite.com"
                          value={profileForm.websiteUrl}
                          onChange={(e) => setProfileForm({ ...profileForm, websiteUrl: e.target.value })}
                          className="mt-1.5"
                        />
                      </div>
                    </div>
                  </CardContent>
                </Card>

                <Card>
                  <CardHeader><CardTitle>Skills</CardTitle></CardHeader>
                  <CardContent>
                    <div className="flex gap-2 mb-3">
                      <Input
                        placeholder="Add a skill..."
                        value={skillInput}
                        onChange={(e) => setSkillInput(e.target.value)}
                        onKeyDown={(e) => e.key === "Enter" && (e.preventDefault(), addSkill())}
                      />
                      <Button onClick={addSkill} variant="outline" size="icon"><Plus className="w-4 h-4" /></Button>
                    </div>
                    <div className="flex flex-wrap gap-2">
                      {skills.map((skill) => (
                        <Badge key={skill} variant="secondary" className="gap-1.5 pr-1">
                          {skill}
                          <button onClick={() => setSkills(skills.filter(s => s !== skill))} className="hover:text-destructive">
                            <X className="w-3 h-3" />
                          </button>
                        </Badge>
                      ))}
                      {skills.length === 0 && <p className="text-sm text-muted-foreground">No skills added yet.</p>}
                    </div>
                  </CardContent>
                </Card>

                <Button
                  onClick={handleProfileSave}
                  disabled={profileMutation.isPending}
                  className="bg-primary hover:bg-primary/90"
                >
                  {profileMutation.isPending ? "Saving..." : "Save Profile"}
                </Button>
              </div>

              {/* CV Upload */}
              <div className="space-y-4">
                <Card>
                  <CardHeader><CardTitle>CV / Resume</CardTitle></CardHeader>
                  <CardContent>
                    {profile?.cvUrl && (
                      <div className="flex items-center gap-2 p-3 bg-primary/5 rounded-lg mb-4">
                        <FileText className="w-5 h-5 text-primary" />
                        <div className="flex-1 min-w-0">
                          <p className="text-sm font-medium truncate">Current CV</p>
                          <a href={profile.cvUrl} target="_blank" rel="noopener noreferrer" className="text-xs text-primary hover:underline">View / Download</a>
                        </div>
                      </div>
                    )}
                    <div className="border-2 border-dashed border-border rounded-xl p-6 text-center">
                      <Upload className="w-8 h-8 text-muted-foreground mx-auto mb-2" />
                      <p className="text-sm font-medium mb-1">Upload your CV</p>
                      <p className="text-xs text-muted-foreground mb-3">PDF, DOC, DOCX up to 5MB</p>
                      <input
                        type="file"
                        accept=".pdf,.doc,.docx"
                        onChange={(e) => setCvFile(e.target.files?.[0] ?? null)}
                        className="hidden"
                        id="cv-upload"
                      />
                      <label htmlFor="cv-upload" className="cursor-pointer">
                        <Button variant="outline" size="sm" asChild><span>Choose File</span></Button>
                      </label>
                      {cvFile && <p className="text-xs text-muted-foreground mt-2">{cvFile.name}</p>}
                    </div>
                    {cvFile && (
                      <Button
                        onClick={handleCvUpload}
                        disabled={cvMutation.isPending}
                        className="w-full mt-3 bg-primary hover:bg-primary/90"
                      >
                        {cvMutation.isPending ? "Uploading..." : "Upload CV"}
                      </Button>
                    )}
                  </CardContent>
                </Card>
              </div>
            </div>
          </TabsContent>

          {/* Applications Tab */}
          <TabsContent value="applications">
            <div className="space-y-4">
              <h2 className="text-lg font-semibold">My Applications ({applications?.length ?? 0})</h2>
              {applications && applications.length > 0 ? (
                applications.map(({ application, job, org }) => (
                  <div key={application.id} className="bg-white rounded-xl border border-border p-5">
                    <div className="flex items-start gap-4">
                      <div className="w-10 h-10 rounded-lg bg-primary/10 flex items-center justify-center shrink-0">
                        <Building2 className="w-5 h-5 text-primary" />
                      </div>
                      <div className="flex-1 min-w-0">
                        <div className="flex items-start justify-between gap-2">
                          <div>
                            <Link href={`/jobs/${job?.slug}`} className="font-semibold hover:text-primary transition-colors">
                              {job?.title ?? "Job"}
                            </Link>
                            <p className="text-sm text-muted-foreground">{org?.name}</p>
                          </div>
                          <span className={`text-xs font-medium px-2.5 py-1 rounded-full shrink-0 ${STATUS_COLORS[application.status]}`}>
                            {application.status.charAt(0).toUpperCase() + application.status.slice(1)}
                          </span>
                        </div>
                        <div className="flex flex-wrap gap-3 mt-2 text-xs text-muted-foreground">
                          {job?.location && <span className="flex items-center gap-1"><MapPin className="w-3 h-3" />{job.location}</span>}
                          {job?.jobType && <span>{JOB_TYPES[job.jobType]}</span>}
                          <span className="flex items-center gap-1"><Clock className="w-3 h-3" />Applied {new Date(application.appliedAt).toLocaleDateString("en-IN")}</span>
                        </div>
                      </div>
                    </div>
                  </div>
                ))
              ) : (
                <div className="text-center py-16 bg-white rounded-xl border border-border">
                  <Briefcase className="w-12 h-12 text-muted-foreground mx-auto mb-4" />
                  <h3 className="text-lg font-semibold mb-2">No applications yet</h3>
                  <p className="text-muted-foreground mb-6">Start applying to jobs that match your interests.</p>
                  <Button asChild className="bg-primary hover:bg-primary/90"><Link href="/jobs">Browse Jobs</Link></Button>
                </div>
              )}
            </div>
          </TabsContent>

          {/* Saved Jobs Tab */}
          <TabsContent value="saved">
            <div className="space-y-4">
              <h2 className="text-lg font-semibold">Saved Jobs ({savedJobs?.length ?? 0})</h2>
              {savedJobs && savedJobs.length > 0 ? (
                savedJobs.map(({ saved, job, org }) => (
                  <div key={saved.id} className="bg-white rounded-xl border border-border p-5">
                    <div className="flex items-start gap-4">
                      <div className="w-10 h-10 rounded-lg bg-primary/10 flex items-center justify-center shrink-0">
                        <Building2 className="w-5 h-5 text-primary" />
                      </div>
                      <div className="flex-1 min-w-0">
                        <Link href={`/jobs/${job?.slug}`} className="font-semibold hover:text-primary transition-colors">
                          {job?.title ?? "Job"}
                        </Link>
                        <p className="text-sm text-muted-foreground">{org?.name}</p>
                        <div className="flex flex-wrap gap-3 mt-2 text-xs text-muted-foreground">
                          {job?.city && <span className="flex items-center gap-1"><MapPin className="w-3 h-3" />{job.city}</span>}
                          {job?.jobType && <span>{JOB_TYPES[job.jobType]}</span>}
                        </div>
                      </div>
                      <div className="flex gap-2 shrink-0">
                        <Button asChild size="sm" className="bg-primary hover:bg-primary/90">
                          <Link href={`/jobs/${job?.slug}`}>View</Link>
                        </Button>
                        <Button
                          size="sm"
                          variant="outline"
                          onClick={() => job && saveMutation.mutate({ jobId: job.id })}
                        >
                          Remove
                        </Button>
                      </div>
                    </div>
                  </div>
                ))
              ) : (
                <div className="text-center py-16 bg-white rounded-xl border border-border">
                  <Bookmark className="w-12 h-12 text-muted-foreground mx-auto mb-4" />
                  <h3 className="text-lg font-semibold mb-2">No saved jobs</h3>
                  <p className="text-muted-foreground mb-6">Save jobs you're interested in to review them later.</p>
                  <Button asChild className="bg-primary hover:bg-primary/90"><Link href="/jobs">Browse Jobs</Link></Button>
                </div>
              )}
            </div>
          </TabsContent>

          {/* Job Alerts Tab */}
          <TabsContent value="alerts">
            <div className="max-w-lg">
              <Card>
                <CardHeader>
                  <CardTitle>Create Job Alert</CardTitle>
                  <p className="text-sm text-muted-foreground">Get notified when new matching jobs are posted.</p>
                </CardHeader>
                <CardContent className="space-y-4">
                  <div>
                    <Label>Email Address</Label>
                    <Input
                      type="email"
                      value={alertForm.email}
                      onChange={(e) => setAlertForm({ ...alertForm, email: e.target.value })}
                      className="mt-1.5"
                    />
                  </div>
                  <div>
                    <Label>Keywords</Label>
                    <Input
                      placeholder="e.g., Program Manager, Field Officer"
                      value={alertForm.keywords}
                      onChange={(e) => setAlertForm({ ...alertForm, keywords: e.target.value })}
                      className="mt-1.5"
                    />
                  </div>
                  <div>
                    <Label>Location</Label>
                    <Input
                      placeholder="e.g., Delhi, Mumbai"
                      value={alertForm.location}
                      onChange={(e) => setAlertForm({ ...alertForm, location: e.target.value })}
                      className="mt-1.5"
                    />
                  </div>
                  <Button
                    onClick={() => alertMutation.mutate(alertForm)}
                    disabled={alertMutation.isPending || !alertForm.email}
                    className="w-full bg-primary hover:bg-primary/90"
                  >
                    {alertMutation.isPending ? "Creating..." : "Create Alert"}
                  </Button>
                </CardContent>
              </Card>
            </div>
          </TabsContent>
        </Tabs>
      </div>

      <Footer />
    </div>
  );
}
