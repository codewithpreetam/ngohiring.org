import { useState } from "react";
import { useLocation } from "wouter";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Textarea } from "@/components/ui/textarea";
import { Label } from "@/components/ui/label";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { trpc } from "@/lib/trpc";
import { useAuth } from "@/_core/hooks/useAuth";
import { getLoginUrl } from "@/const";
import Navbar from "@/components/Navbar";
import Footer from "@/components/Footer";
import { toast } from "sonner";
import { Building2, Upload, Shield, CheckCircle, FileText, AlertCircle } from "lucide-react";

const CAUSE_AREAS = [
  "Education", "Health", "Environment", "Women Empowerment",
  "Child Rights", "Livelihood", "Disability", "Rural Development",
  "Disaster Relief", "Human Rights"
];

const DOC_TYPES = [
  { value: "aadhar", label: "Aadhar Card" },
  { value: "pan", label: "PAN Card" },
  { value: "ngo_darpan", label: "NGO Darpan Registration" },
  { value: "govt_id", label: "Government-Approved ID" },
  { value: "other", label: "Other Document" },
];

export default function EmployerRegister() {
  const [, navigate] = useLocation();
  const { user, isAuthenticated, loading } = useAuth();
  const utils = trpc.useUtils();

  const { data: existingOrg } = trpc.org.getMine.useQuery(undefined, { enabled: isAuthenticated });

  const [step, setStep] = useState(1);
  const [orgId, setOrgId] = useState<number | null>(null);
  const [form, setForm] = useState({
    name: "", description: "", website: "", email: user?.email ?? "",
    phone: "", address: "", city: "", state: "", country: "India",
    causeAreas: [] as string[],
  });
  const [docType, setDocType] = useState("ngo_darpan");
  const [docFile, setDocFile] = useState<File | null>(null);

  const createMutation = trpc.org.create.useMutation({
    onSuccess: () => {
      toast.success("Organization registered! Now upload your verification document.");
      utils.org.getMine.invalidate();
      setStep(2);
    },
    onError: (e) => toast.error(e.message),
  });

  const uploadDocMutation = trpc.org.uploadDoc.useMutation({
    onSuccess: () => {
      toast.success("Document uploaded! Your organization is pending admin approval.");
      utils.org.getMine.invalidate();
      setStep(3);
    },
    onError: (e) => toast.error(e.message),
  });

  const handleCreateOrg = () => {
    if (!form.name.trim()) { toast.error("Organization name is required."); return; }
    createMutation.mutate(form);
  };

  const handleDocUpload = async () => {
    if (!docFile || !orgId) { toast.error("Please select a document."); return; }
    const buffer = await docFile.arrayBuffer();
    const base64 = btoa(Array.from(new Uint8Array(buffer)).map(b => String.fromCharCode(b)).join(""));
    uploadDocMutation.mutate({
      organizationId: orgId,
      docType: docType as any,
      fileName: docFile.name,
      fileBase64: base64,
      mimeType: docFile.type,
    });
  };

  const toggleCauseArea = (area: string) => {
    setForm(f => ({
      ...f,
      causeAreas: f.causeAreas.includes(area)
        ? f.causeAreas.filter(a => a !== area)
        : [...f.causeAreas, area]
    }));
  };

  if (loading) return <div className="min-h-screen flex items-center justify-center"><div className="animate-spin w-8 h-8 border-2 border-primary border-t-transparent rounded-full" /></div>;

  if (!isAuthenticated) {
    return (
      <div className="min-h-screen flex flex-col">
        <Navbar />
        <div className="flex-1 flex items-center justify-center">
          <div className="text-center max-w-md px-4">
            <Building2 className="w-16 h-16 text-muted-foreground mx-auto mb-4" />
            <h2 className="text-2xl font-bold mb-2">Sign In Required</h2>
            <p className="text-muted-foreground mb-6">Please sign in to register your organization.</p>
            <Button asChild className="bg-primary hover:bg-primary/90"><a href={getLoginUrl()}>Sign In</a></Button>
          </div>
        </div>
        <Footer />
      </div>
    );
  }

  // Already registered
  if (existingOrg) {
    return (
      <div className="min-h-screen flex flex-col">
        <Navbar />
        <div className="flex-1 flex items-center justify-center p-4">
          <Card className="max-w-md w-full">
            <CardContent className="pt-8 pb-8 text-center">
              {existingOrg.verificationStatus === "approved" ? (
                <>
                  <CheckCircle className="w-16 h-16 text-green-500 mx-auto mb-4" />
                  <h2 className="text-xl font-bold mb-2">Organization Verified!</h2>
                  <p className="text-muted-foreground mb-6">{existingOrg.name} is verified and approved.</p>
                  <Button asChild className="bg-primary hover:bg-primary/90">
                    <a href="/employer/dashboard">Go to Dashboard</a>
                  </Button>
                </>
              ) : existingOrg.verificationStatus === "rejected" ? (
                <>
                  <AlertCircle className="w-16 h-16 text-destructive mx-auto mb-4" />
                  <h2 className="text-xl font-bold mb-2">Verification Rejected</h2>
                  <p className="text-muted-foreground mb-2">{existingOrg.verificationNotes ?? "Your documents were not accepted."}</p>
                  <p className="text-sm text-muted-foreground mb-6">Please contact support for assistance.</p>
                </>
              ) : (
                <>
                  <Shield className="w-16 h-16 text-amber-500 mx-auto mb-4" />
                  <h2 className="text-xl font-bold mb-2">Pending Verification</h2>
                  <p className="text-muted-foreground mb-2">{existingOrg.name} is under review.</p>
                  <p className="text-sm text-muted-foreground">Our team will verify your documents within 2–3 business days.</p>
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

      <div className="container py-10 flex-1">
        <div className="max-w-2xl mx-auto">
          <div className="text-center mb-8">
            <Building2 className="w-12 h-12 text-primary mx-auto mb-3" />
            <h1 className="text-3xl font-bold">Register Your NGO</h1>
            <p className="text-muted-foreground mt-2">Get verified and start posting jobs to thousands of social sector professionals.</p>
          </div>

          {/* Steps */}
          <div className="flex items-center justify-center gap-4 mb-10">
            {[1, 2, 3].map((s) => (
              <div key={s} className="flex items-center gap-2">
                <div className={`w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold ${step >= s ? "bg-primary text-primary-foreground" : "bg-muted text-muted-foreground"}`}>
                  {step > s ? <CheckCircle className="w-5 h-5" /> : s}
                </div>
                <span className={`text-sm ${step >= s ? "text-foreground font-medium" : "text-muted-foreground"}`}>
                  {s === 1 ? "Organization Info" : s === 2 ? "Upload Documents" : "Pending Review"}
                </span>
                {s < 3 && <div className={`w-8 h-0.5 ${step > s ? "bg-primary" : "bg-border"}`} />}
              </div>
            ))}
          </div>

          {step === 1 && (
            <Card>
              <CardHeader><CardTitle>Organization Details</CardTitle></CardHeader>
              <CardContent className="space-y-4">
                <div>
                  <Label>Organization Name *</Label>
                  <Input
                    placeholder="e.g., Teach For India"
                    value={form.name}
                    onChange={(e) => setForm({ ...form, name: e.target.value })}
                    className="mt-1.5"
                  />
                </div>
                <div>
                  <Label>Description</Label>
                  <Textarea
                    placeholder="Tell job seekers about your organization's mission..."
                    value={form.description}
                    onChange={(e) => setForm({ ...form, description: e.target.value })}
                    rows={4}
                    className="mt-1.5"
                  />
                </div>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                    <Label>Website</Label>
                    <Input placeholder="https://yourorg.org" value={form.website} onChange={(e) => setForm({ ...form, website: e.target.value })} className="mt-1.5" />
                  </div>
                  <div>
                    <Label>Contact Email</Label>
                    <Input type="email" placeholder="hr@yourorg.org" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} className="mt-1.5" />
                  </div>
                </div>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                    <Label>City</Label>
                    <Input placeholder="New Delhi" value={form.city} onChange={(e) => setForm({ ...form, city: e.target.value })} className="mt-1.5" />
                  </div>
                  <div>
                    <Label>State</Label>
                    <Input placeholder="Delhi" value={form.state} onChange={(e) => setForm({ ...form, state: e.target.value })} className="mt-1.5" />
                  </div>
                </div>
                <div>
                  <Label>Cause Areas</Label>
                  <div className="flex flex-wrap gap-2 mt-2">
                    {CAUSE_AREAS.map((area) => (
                      <button
                        key={area}
                        type="button"
                        onClick={() => toggleCauseArea(area)}
                        className={`px-3 py-1.5 rounded-full text-sm border transition-colors ${form.causeAreas.includes(area) ? "bg-primary text-primary-foreground border-primary" : "border-border hover:border-primary hover:text-primary"}`}
                      >
                        {area}
                      </button>
                    ))}
                  </div>
                </div>
                <Button
                  onClick={handleCreateOrg}
                  disabled={createMutation.isPending}
                  className="w-full bg-primary hover:bg-primary/90 mt-2"
                >
                  {createMutation.isPending ? "Registering..." : "Continue to Document Upload"}
                </Button>
              </CardContent>
            </Card>
          )}

          {step === 2 && (
            <Card>
              <CardHeader>
                <CardTitle>Upload Verification Document</CardTitle>
                <p className="text-sm text-muted-foreground">Upload an official document to verify your organization's identity.</p>
              </CardHeader>
              <CardContent className="space-y-5">
                <div className="bg-amber-50 border border-amber-200 rounded-xl p-4 flex gap-3">
                  <Shield className="w-5 h-5 text-amber-600 shrink-0 mt-0.5" />
                  <div>
                    <p className="text-sm font-medium text-amber-800">Why do we need this?</p>
                    <p className="text-xs text-amber-700 mt-1">We verify all organizations to ensure job seekers are applying to legitimate NGOs. Your documents are reviewed only by our admin team.</p>
                  </div>
                </div>
                <div>
                  <Label>Document Type</Label>
                  <Select value={docType} onValueChange={setDocType}>
                    <SelectTrigger className="mt-1.5">
                      <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                      {DOC_TYPES.map(d => <SelectItem key={d.value} value={d.value}>{d.label}</SelectItem>)}
                    </SelectContent>
                  </Select>
                </div>
                <div>
                  <Label>Upload Document</Label>
                  <div className="border-2 border-dashed border-border rounded-xl p-8 text-center mt-1.5">
                    <FileText className="w-10 h-10 text-muted-foreground mx-auto mb-3" />
                    <p className="text-sm font-medium mb-1">Select your document</p>
                    <p className="text-xs text-muted-foreground mb-4">PDF, JPG, PNG up to 10MB</p>
                    <input
                      type="file"
                      accept=".pdf,.jpg,.jpeg,.png"
                      onChange={(e) => setDocFile(e.target.files?.[0] ?? null)}
                      className="hidden"
                      id="doc-upload"
                    />
                    <label htmlFor="doc-upload" className="cursor-pointer">
                      <Button variant="outline" asChild><span><Upload className="w-4 h-4 mr-2" />Choose File</span></Button>
                    </label>
                    {docFile && (
                      <p className="text-sm text-primary mt-3 flex items-center justify-center gap-2">
                        <CheckCircle className="w-4 h-4" />{docFile.name}
                      </p>
                    )}
                  </div>
                </div>
                <Button
                  onClick={handleDocUpload}
                  disabled={uploadDocMutation.isPending || !docFile}
                  className="w-full bg-primary hover:bg-primary/90"
                >
                  {uploadDocMutation.isPending ? "Uploading..." : "Submit for Verification"}
                </Button>
              </CardContent>
            </Card>
          )}

          {step === 3 && (
            <Card>
              <CardContent className="pt-10 pb-10 text-center">
                <Shield className="w-20 h-20 text-amber-500 mx-auto mb-5" />
                <h2 className="text-2xl font-bold mb-3">Under Review</h2>
                <p className="text-muted-foreground mb-2">Your organization is pending admin approval.</p>
                <p className="text-sm text-muted-foreground mb-8">Our team will review your documents within 2–3 business days. You'll be notified by email once approved.</p>
                <Button asChild variant="outline"><a href="/">Return to Home</a></Button>
              </CardContent>
            </Card>
          )}
        </div>
      </div>

      <Footer />
    </div>
  );
}
