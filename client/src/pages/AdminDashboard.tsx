import { useState } from "react";
import { Link } from "wouter";
import { Button } from "@/components/ui/button";
import { Badge } from "@/components/ui/badge";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Dialog, DialogContent, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Textarea } from "@/components/ui/textarea";
import { Label } from "@/components/ui/label";
import { trpc } from "@/lib/trpc";
import { useAuth } from "@/_core/hooks/useAuth";
import { getLoginUrl } from "@/const";
import Navbar from "@/components/Navbar";
import Footer from "@/components/Footer";
import { toast } from "sonner";
import {
  Users, Building2, Briefcase, CheckCircle, XCircle, Eye,
  FileText, Shield, LayoutDashboard, Mail, Star, AlertCircle
} from "lucide-react";

export default function AdminDashboard() {
  const { user, isAuthenticated, loading } = useAuth();
  const utils = trpc.useUtils();

  const { data: stats } = trpc.admin.stats.useQuery(undefined, { enabled: isAuthenticated && user?.role === "admin" });
  const { data: allUsers } = trpc.admin.listUsers.useQuery({ limit: 20, offset: 0 }, { enabled: isAuthenticated && user?.role === "admin" });
  const { data: pendingOrgs } = trpc.admin.listOrgs.useQuery({ status: "pending" }, { enabled: isAuthenticated && user?.role === "admin" });
  const { data: allOrgs } = trpc.admin.listOrgs.useQuery({ status: "all" }, { enabled: isAuthenticated && user?.role === "admin" });
  const { data: pendingJobs } = trpc.admin.listPendingJobs.useQuery(undefined, { enabled: isAuthenticated && user?.role === "admin" });
  const { data: messages } = trpc.admin.listMessages.useQuery(undefined, { enabled: isAuthenticated && user?.role === "admin" });

  const [reviewOrgId, setReviewOrgId] = useState<number | null>(null);
  const [reviewNotes, setReviewNotes] = useState("");
  const { data: orgDocs } = trpc.admin.getOrgDocs.useQuery({ orgId: reviewOrgId! }, { enabled: !!reviewOrgId });

  const approveOrgMutation = trpc.admin.approveOrg.useMutation({
    onSuccess: () => {
      toast.success("Organization status updated!");
      setReviewOrgId(null);
      utils.admin.listOrgs.invalidate();
      utils.admin.stats.invalidate();
    },
    onError: (e) => toast.error(e.message),
  });

  const approveJobMutation = trpc.admin.approveJob.useMutation({
    onSuccess: () => {
      toast.success("Job status updated!");
      utils.admin.listPendingJobs.invalidate();
      utils.admin.stats.invalidate();
    },
    onError: (e) => toast.error(e.message),
  });

  const featureJobMutation = trpc.admin.featureJob.useMutation({
    onSuccess: () => { toast.success("Job featured status updated!"); utils.admin.listPendingJobs.invalidate(); },
  });

  if (loading) return <div className="min-h-screen flex items-center justify-center"><div className="animate-spin w-8 h-8 border-2 border-primary border-t-transparent rounded-full" /></div>;

  if (!isAuthenticated || user?.role !== "admin") {
    return (
      <div className="min-h-screen flex flex-col">
        <Navbar />
        <div className="flex-1 flex items-center justify-center">
          <div className="text-center max-w-md px-4">
            <Shield className="w-16 h-16 text-muted-foreground mx-auto mb-4" />
            <h2 className="text-2xl font-bold mb-2">Admin Access Required</h2>
            <p className="text-muted-foreground mb-6">You don't have permission to access this page.</p>
            {!isAuthenticated && <Button asChild><a href={getLoginUrl()}>Sign In</a></Button>}
          </div>
        </div>
        <Footer />
      </div>
    );
  }

  const reviewOrg = allOrgs?.find(o => o.id === reviewOrgId);

  return (
    <div className="min-h-screen flex flex-col bg-background">
      <Navbar />

      <div className="bg-primary/5 border-b border-border py-6">
        <div className="container">
          <div className="flex items-center gap-3">
            <LayoutDashboard className="w-8 h-8 text-primary" />
            <div>
              <h1 className="text-2xl font-bold">Admin Dashboard</h1>
              <p className="text-sm text-muted-foreground">Manage users, organizations, and content</p>
            </div>
          </div>
          {stats && (
            <div className="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6">
              {[
                { label: "Total Users", value: stats.totalUsers, icon: Users, color: "text-blue-600" },
                { label: "Active Jobs", value: stats.totalJobs, icon: Briefcase, color: "text-green-600" },
                { label: "Pending Orgs", value: stats.pendingOrgs, icon: Building2, color: "text-amber-600" },
                { label: "Pending Jobs", value: stats.pendingJobs, icon: FileText, color: "text-purple-600" },
              ].map(({ label, value, icon: Icon, color }) => (
                <div key={label} className="bg-white rounded-xl border border-border p-4">
                  <div className="flex items-center gap-3">
                    <Icon className={`w-6 h-6 ${color}`} />
                    <div>
                      <div className="text-2xl font-bold">{value}</div>
                      <div className="text-xs text-muted-foreground">{label}</div>
                    </div>
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>
      </div>

      <div className="container py-8 flex-1">
        <Tabs defaultValue="orgs">
          <TabsList className="mb-6 flex-wrap h-auto gap-1">
            <TabsTrigger value="orgs" className="gap-2">
              <Building2 className="w-4 h-4" />Orgs
              {stats?.pendingOrgs ? <Badge className="bg-amber-500 text-white border-0 text-xs px-1.5 py-0 h-5">{stats.pendingOrgs}</Badge> : null}
            </TabsTrigger>
            <TabsTrigger value="jobs" className="gap-2">
              <Briefcase className="w-4 h-4" />Jobs
              {stats?.pendingJobs ? <Badge className="bg-amber-500 text-white border-0 text-xs px-1.5 py-0 h-5">{stats.pendingJobs}</Badge> : null}
            </TabsTrigger>
            <TabsTrigger value="users" className="gap-2"><Users className="w-4 h-4" />Users</TabsTrigger>
            <TabsTrigger value="messages" className="gap-2"><Mail className="w-4 h-4" />Messages</TabsTrigger>
          </TabsList>

          {/* Organizations Tab */}
          <TabsContent value="orgs">
            <div className="space-y-4">
              <h2 className="text-lg font-semibold">All Organizations ({allOrgs?.length ?? 0})</h2>
              {allOrgs?.map((org) => (
                <div key={org.id} className="bg-white rounded-xl border border-border p-5">
                  <div className="flex items-start justify-between gap-4">
                    <div className="flex-1 min-w-0">
                      <div className="flex items-center gap-3 flex-wrap">
                        <h3 className="font-semibold">{org.name}</h3>
                        <span className={`text-xs font-medium px-2.5 py-1 rounded-full ${
                          org.verificationStatus === "approved" ? "bg-green-100 text-green-700" :
                          org.verificationStatus === "rejected" ? "bg-red-100 text-red-700" :
                          "bg-amber-100 text-amber-700"
                        }`}>
                          {org.verificationStatus.charAt(0).toUpperCase() + org.verificationStatus.slice(1)}
                        </span>
                      </div>
                      <p className="text-sm text-muted-foreground mt-1">{[org.city, org.state, org.country].filter(Boolean).join(", ")}</p>
                      {org.website && <a href={org.website} target="_blank" rel="noopener noreferrer" className="text-xs text-primary hover:underline">{org.website}</a>}
                      <p className="text-xs text-muted-foreground mt-1">Registered {new Date(org.createdAt).toLocaleDateString("en-IN")}</p>
                    </div>
                    <Button
                      size="sm"
                      variant="outline"
                      onClick={() => { setReviewOrgId(org.id); setReviewNotes(""); }}
                      className="gap-1.5 shrink-0"
                    >
                      <Eye className="w-4 h-4" /> Review
                    </Button>
                  </div>
                </div>
              ))}
            </div>
          </TabsContent>

          {/* Jobs Tab */}
          <TabsContent value="jobs">
            <div className="space-y-4">
              <h2 className="text-lg font-semibold">Pending Job Approvals ({pendingJobs?.length ?? 0})</h2>
              {pendingJobs && pendingJobs.length > 0 ? (
                pendingJobs.map(({ job, org }) => (
                  <div key={job.id} className="bg-white rounded-xl border border-border p-5">
                    <div className="flex items-start justify-between gap-4">
                      <div className="flex-1 min-w-0">
                        <h3 className="font-semibold">{job.title}</h3>
                        <p className="text-sm text-muted-foreground">{org?.name}</p>
                        <p className="text-xs text-muted-foreground mt-1 line-clamp-2">{job.description}</p>
                        <div className="flex gap-2 mt-2">
                          <span className="badge-teal">{job.jobType.replace("_", " ")}</span>
                          {job.location && <span className="text-xs text-muted-foreground">{job.location}</span>}
                        </div>
                      </div>
                      <div className="flex gap-2 shrink-0">
                        <Button
                          size="sm"
                          className="bg-green-600 hover:bg-green-700 text-white gap-1"
                          onClick={() => approveJobMutation.mutate({ jobId: job.id, approve: true })}
                          disabled={approveJobMutation.isPending}
                        >
                          <CheckCircle className="w-4 h-4" /> Approve
                        </Button>
                        <Button
                          size="sm"
                          variant="outline"
                          className="text-destructive border-destructive/30 gap-1"
                          onClick={() => approveJobMutation.mutate({ jobId: job.id, approve: false })}
                          disabled={approveJobMutation.isPending}
                        >
                          <XCircle className="w-4 h-4" /> Reject
                        </Button>
                        <Button
                          size="sm"
                          variant="outline"
                          className="gap-1"
                          onClick={() => featureJobMutation.mutate({ jobId: job.id, featured: !job.isFeatured })}
                        >
                          <Star className={`w-4 h-4 ${job.isFeatured ? "fill-amber-500 text-amber-500" : ""}`} />
                        </Button>
                      </div>
                    </div>
                  </div>
                ))
              ) : (
                <div className="text-center py-12 bg-white rounded-xl border border-border">
                  <CheckCircle className="w-12 h-12 text-green-500 mx-auto mb-3" />
                  <p className="text-muted-foreground">No pending job approvals.</p>
                </div>
              )}
            </div>
          </TabsContent>

          {/* Users Tab */}
          <TabsContent value="users">
            <div className="space-y-3">
              <h2 className="text-lg font-semibold">All Users ({allUsers?.length ?? 0})</h2>
              <div className="bg-white rounded-xl border border-border overflow-hidden">
                <table className="w-full text-sm">
                  <thead className="bg-muted/50">
                    <tr>
                      <th className="text-left p-3 font-medium">Name</th>
                      <th className="text-left p-3 font-medium">Email</th>
                      <th className="text-left p-3 font-medium">Role</th>
                      <th className="text-left p-3 font-medium">Type</th>
                      <th className="text-left p-3 font-medium">Joined</th>
                    </tr>
                  </thead>
                  <tbody>
                    {allUsers?.map((u) => (
                      <tr key={u.id} className="border-t border-border hover:bg-muted/30">
                        <td className="p-3 font-medium">{u.name ?? "—"}</td>
                        <td className="p-3 text-muted-foreground">{u.email ?? "—"}</td>
                        <td className="p-3">
                          <span className={`text-xs font-medium px-2 py-0.5 rounded-full ${u.role === "admin" ? "bg-purple-100 text-purple-700" : "bg-gray-100 text-gray-600"}`}>
                            {u.role}
                          </span>
                        </td>
                        <td className="p-3">
                          <span className="text-xs text-muted-foreground">{u.userType ?? "unset"}</span>
                        </td>
                        <td className="p-3 text-muted-foreground">{new Date(u.createdAt).toLocaleDateString("en-IN")}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </div>
          </TabsContent>

          {/* Messages Tab */}
          <TabsContent value="messages">
            <div className="space-y-4">
              <h2 className="text-lg font-semibold">Contact Messages ({messages?.length ?? 0})</h2>
              {messages?.map((msg) => (
                <div key={msg.id} className="bg-white rounded-xl border border-border p-5">
                  <div className="flex items-start justify-between gap-3">
                    <div>
                      <p className="font-medium">{msg.name}</p>
                      <p className="text-sm text-muted-foreground">{msg.email}</p>
                      {msg.subject && <p className="text-sm font-medium mt-1">{msg.subject}</p>}
                      <p className="text-sm text-muted-foreground mt-2 line-clamp-3">{msg.message}</p>
                    </div>
                    <p className="text-xs text-muted-foreground shrink-0">{new Date(msg.createdAt).toLocaleDateString("en-IN")}</p>
                  </div>
                </div>
              ))}
              {(!messages || messages.length === 0) && (
                <div className="text-center py-12 bg-white rounded-xl border border-border">
                  <Mail className="w-12 h-12 text-muted-foreground mx-auto mb-3" />
                  <p className="text-muted-foreground">No messages yet.</p>
                </div>
              )}
            </div>
          </TabsContent>
        </Tabs>
      </div>

      {/* Org Review Dialog */}
      <Dialog open={!!reviewOrgId} onOpenChange={() => setReviewOrgId(null)}>
        <DialogContent className="max-w-2xl max-h-[90vh] overflow-y-auto">
          <DialogHeader>
            <DialogTitle>Review Organization: {reviewOrg?.name}</DialogTitle>
          </DialogHeader>
          {reviewOrg && (
            <div className="space-y-4 mt-2">
              <div className="grid grid-cols-2 gap-3 text-sm">
                <div><span className="text-muted-foreground">Website:</span> {reviewOrg.website ? <a href={reviewOrg.website} className="text-primary hover:underline" target="_blank" rel="noopener noreferrer">{reviewOrg.website}</a> : "—"}</div>
                <div><span className="text-muted-foreground">Email:</span> {reviewOrg.email ?? "—"}</div>
                <div><span className="text-muted-foreground">City:</span> {reviewOrg.city ?? "—"}</div>
                <div><span className="text-muted-foreground">State:</span> {reviewOrg.state ?? "—"}</div>
              </div>
              {reviewOrg.description && <p className="text-sm text-muted-foreground border-t border-border pt-3">{reviewOrg.description}</p>}

              {/* Documents */}
              <div className="border-t border-border pt-3">
                <h4 className="font-medium mb-3">Verification Documents</h4>
                {orgDocs && orgDocs.length > 0 ? (
                  <div className="space-y-2">
                    {orgDocs.map((doc) => (
                      <div key={doc.id} className="flex items-center justify-between p-3 bg-muted/50 rounded-lg">
                        <div className="flex items-center gap-2">
                          <FileText className="w-4 h-4 text-primary" />
                          <div>
                            <p className="text-sm font-medium">{doc.docType.replace("_", " ").toUpperCase()}</p>
                            <p className="text-xs text-muted-foreground">{doc.originalName}</p>
                          </div>
                        </div>
                        <a href={doc.docUrl} target="_blank" rel="noopener noreferrer">
                          <Button size="sm" variant="outline" className="gap-1.5">
                            <Eye className="w-4 h-4" /> View
                          </Button>
                        </a>
                      </div>
                    ))}
                  </div>
                ) : (
                  <p className="text-sm text-muted-foreground">No documents uploaded.</p>
                )}
              </div>

              <div>
                <Label>Review Notes (optional)</Label>
                <Textarea
                  placeholder="Add notes for the organization..."
                  value={reviewNotes}
                  onChange={(e) => setReviewNotes(e.target.value)}
                  rows={3}
                  className="mt-1.5"
                />
              </div>

              <div className="flex gap-3">
                <Button
                  className="flex-1 bg-green-600 hover:bg-green-700 text-white gap-2"
                  onClick={() => approveOrgMutation.mutate({ orgId: reviewOrgId!, approve: true, notes: reviewNotes })}
                  disabled={approveOrgMutation.isPending}
                >
                  <CheckCircle className="w-4 h-4" /> Approve
                </Button>
                <Button
                  variant="outline"
                  className="flex-1 text-destructive border-destructive/30 gap-2"
                  onClick={() => approveOrgMutation.mutate({ orgId: reviewOrgId!, approve: false, notes: reviewNotes })}
                  disabled={approveOrgMutation.isPending}
                >
                  <XCircle className="w-4 h-4" /> Reject
                </Button>
              </div>
            </div>
          )}
        </DialogContent>
      </Dialog>

      <Footer />
    </div>
  );
}
