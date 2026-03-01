import { useState } from "react";
import { Button } from "@/components/ui/button";
import { Badge } from "@/components/ui/badge";
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogDescription } from "@/components/ui/dialog";
import { Link } from "wouter";
import {
  Building2, MapPin, Clock, CheckCircle, AlertCircle, XCircle, Trophy,
  ChevronDown, ChevronUp, FileText, MessageSquare, Calendar, Briefcase
} from "lucide-react";

const STATUS_CONFIG = {
  applied: {
    icon: AlertCircle,
    color: "bg-blue-100 text-blue-700",
    label: "Applied",
    description: "Your application has been submitted",
    step: 1,
  },
  shortlisted: {
    icon: CheckCircle,
    color: "bg-green-100 text-green-700",
    label: "Shortlisted",
    description: "You've been selected for the next round",
    step: 2,
  },
  rejected: {
    icon: XCircle,
    color: "bg-red-100 text-red-700",
    label: "Rejected",
    description: "Unfortunately, you weren't selected",
    step: 3,
  },
  hired: {
    icon: Trophy,
    color: "bg-emerald-100 text-emerald-700",
    label: "Hired",
    description: "Congratulations! You've been hired",
    step: 4,
  },
};

const JOB_TYPES: Record<string, string> = {
  full_time: "Full Time",
  part_time: "Part Time",
  contract: "Contract",
  internship: "Internship",
  volunteer: "Volunteer",
  fellowship: "Fellowship",
};

interface ApplicationTrackerProps {
  applications: Array<{
    application: { id: number; status: string; appliedAt: Date; coverLetter: string | null; cvUrl: string | null };
    job?: { id: number; title: string; slug: string; location: string | null; jobType: string } | null;
    org?: { name: string; logoUrl: string | null } | null;
  }>;
  isLoading?: boolean;
}

export function ApplicationTracker({ applications, isLoading }: ApplicationTrackerProps) {
  const [filterStatus, setFilterStatus] = useState<string | null>(null);
  const [sortBy, setSortBy] = useState<"date" | "status">("date");
  const [selectedApp, setSelectedApp] = useState<(typeof applications)[0] | null>(null);
  const [expandedId, setExpandedId] = useState<number | null>(null);

  const filteredApps = filterStatus
    ? applications.filter(a => a.application.status === filterStatus)
    : applications;

  const sortedApps = [...filteredApps].sort((a, b) => {
    if (sortBy === "date") {
      return new Date(b.application.appliedAt).getTime() - new Date(a.application.appliedAt).getTime();
    }
    const statusOrder = { applied: 1, shortlisted: 2, rejected: 3, hired: 4 };
    return (statusOrder[a.application.status as keyof typeof statusOrder] || 0) -
           (statusOrder[b.application.status as keyof typeof statusOrder] || 0);
  });

  const statusCounts = {
    applied: applications.filter(a => a.application.status === "applied").length,
    shortlisted: applications.filter(a => a.application.status === "shortlisted").length,
    rejected: applications.filter(a => a.application.status === "rejected").length,
    hired: applications.filter(a => a.application.status === "hired").length,
  };

  if (isLoading) {
    return (
      <div className="space-y-4">
        {Array.from({ length: 3 }).map((_, i) => (
          <div key={i} className="bg-white rounded-xl border border-border p-5 animate-pulse">
            <div className="h-5 bg-muted rounded w-1/3 mb-3" />
            <div className="h-4 bg-muted rounded w-1/2" />
          </div>
        ))}
      </div>
    );
  }

  return (
    <div className="space-y-6">
      {/* Status Summary Cards */}
      <div className="grid grid-cols-2 md:grid-cols-4 gap-3">
        {Object.entries(statusCounts).map(([status, count]) => {
          const config = STATUS_CONFIG[status as keyof typeof STATUS_CONFIG];
          const Icon = config.icon;
          return (
            <button
              key={status}
              onClick={() => setFilterStatus(filterStatus === status ? null : status)}
              className={`p-4 rounded-xl border-2 transition-all text-left ${
                filterStatus === status
                  ? "border-primary bg-primary/5"
                  : "border-border hover:border-primary/50"
              }`}
            >
              <div className="flex items-center gap-2 mb-2">
                <Icon className={`w-4 h-4 ${config.color.split(" ")[1]}`} />
                <span className="font-medium text-sm">{count}</span>
              </div>
              <p className="text-xs text-muted-foreground">{config.label}</p>
            </button>
          );
        })}
      </div>

      {/* Filters & Sort */}
      <div className="flex items-center justify-between gap-4 flex-wrap">
        <div className="flex gap-2">
          {filterStatus && (
            <Badge variant="secondary" className="gap-1.5">
              {STATUS_CONFIG[filterStatus as keyof typeof STATUS_CONFIG].label}
              <button onClick={() => setFilterStatus(null)} className="hover:text-destructive">×</button>
            </Badge>
          )}
        </div>
        <div className="flex gap-2">
          <select
            value={sortBy}
            onChange={(e) => setSortBy(e.target.value as "date" | "status")}
            className="text-sm border border-border rounded-lg px-3 py-1.5 bg-background"
          >
            <option value="date">Sort by Date</option>
            <option value="status">Sort by Status</option>
          </select>
        </div>
      </div>

      {/* Applications List */}
      <div className="space-y-3">
        {sortedApps.length > 0 ? (
          sortedApps.map((app) => {
            const statusConfig = STATUS_CONFIG[app.application.status as keyof typeof STATUS_CONFIG];
            const StatusIcon = statusConfig.icon;
            const isExpanded = expandedId === app.application.id;

            return (
              <div key={app.application.id} className="bg-white rounded-xl border border-border overflow-hidden hover:shadow-md transition-shadow">
                <button
                  onClick={() => setExpandedId(isExpanded ? null : app.application.id)}
                  className="w-full p-5 text-left hover:bg-muted/50 transition-colors"
                >
                  <div className="flex items-start gap-4">
                    {/* Logo */}
                    <div className="w-12 h-12 rounded-lg bg-primary/10 flex items-center justify-center shrink-0 overflow-hidden">
                      {app.org?.logoUrl ? (
                        <img src={app.org.logoUrl} alt={app.org.name} className="w-full h-full object-cover" />
                      ) : (
                        <Building2 className="w-6 h-6 text-primary" />
                      )}
                    </div>

                    {/* Content */}
                    <div className="flex-1 min-w-0">
                      <div className="flex items-start justify-between gap-2 mb-2">
                        <div>
                          <Link href={`/jobs/${app.job?.slug}`} className="font-semibold hover:text-primary transition-colors line-clamp-1">
                            {app.job?.title ?? "Job"}
                          </Link>
                          <p className="text-sm text-muted-foreground">{app.org?.name}</p>
                        </div>
                        <div className="flex items-center gap-2 shrink-0">
                          <Badge className={`text-xs ${statusConfig.color}`}>
                            <StatusIcon className="w-3 h-3 mr-1" />
                            {statusConfig.label}
                          </Badge>
                          {isExpanded ? (
                            <ChevronUp className="w-4 h-4 text-muted-foreground" />
                          ) : (
                            <ChevronDown className="w-4 h-4 text-muted-foreground" />
                          )}
                        </div>
                      </div>

                      {/* Meta Info */}
                      <div className="flex flex-wrap gap-3 text-xs text-muted-foreground">
                        {app.job?.location && (
                          <span className="flex items-center gap-1">
                            <MapPin className="w-3 h-3" />{app.job.location}
                          </span>
                        )}
                        {app.job?.jobType && (
                          <span className="flex items-center gap-1">
                            <Briefcase className="w-3 h-3" />{JOB_TYPES[app.job.jobType]}
                          </span>
                        )}
                        <span className="flex items-center gap-1">
                          <Calendar className="w-3 h-3" />
                          {new Date(app.application.appliedAt).toLocaleDateString("en-IN", {
                            day: "numeric",
                            month: "short",
                            year: "numeric",
                          })}
                        </span>
                      </div>
                    </div>
                  </div>
                </button>

                {/* Expanded Details */}
                {isExpanded && (
                  <div className="border-t border-border bg-muted/30 p-5 space-y-4">
                    {/* Status Timeline */}
                    <div>
                      <p className="text-sm font-medium mb-3">Application Status</p>
                      <div className="flex items-center gap-2">
                        {[1, 2, 3, 4].map((step) => {
                          const currentStep = STATUS_CONFIG[app.application.status as keyof typeof STATUS_CONFIG]?.step || 1;
                          const isActive = step <= currentStep;
                          return (
                            <div key={step} className="flex-1">
                              <div className={`h-1 rounded-full ${isActive ? "bg-primary" : "bg-border"}`} />
                            </div>
                          );
                        })}
                      </div>
                      <p className="text-xs text-muted-foreground mt-2">{statusConfig.description}</p>
                    </div>

                    {/* Cover Letter Preview */}
                    {app.application.coverLetter && (
                      <div>
                        <p className="text-sm font-medium mb-2 flex items-center gap-2">
                          <MessageSquare className="w-4 h-4" />Cover Letter
                        </p>
                        <p className="text-sm text-muted-foreground bg-white rounded-lg p-3 line-clamp-3">
                          {app.application.coverLetter}
                        </p>
                      </div>
                    )}

                    {/* CV Link */}
                    {app.application.cvUrl && (
                      <div>
                        <p className="text-sm font-medium mb-2 flex items-center gap-2">
                          <FileText className="w-4 h-4" />CV/Resume
                        </p>
                        <a
                          href={app.application.cvUrl}
                          target="_blank"
                          rel="noopener noreferrer"
                          className="text-sm text-primary hover:underline flex items-center gap-1"
                        >
                          View CV <Clock className="w-3 h-3" />
                        </a>
                      </div>
                    )}

                    {/* Actions */}
                    <div className="flex gap-2 pt-2">
                      <Button
                        asChild
                        size="sm"
                        className="bg-primary hover:bg-primary/90"
                      >
                        <Link href={`/jobs/${app.job?.slug}`}>View Job</Link>
                      </Button>
                      <Button
                        size="sm"
                        variant="outline"
                        onClick={() => setSelectedApp(app)}
                      >
                        View Details
                      </Button>
                    </div>
                  </div>
                )}
              </div>
            );
          })
        ) : (
          <div className="text-center py-16 bg-white rounded-xl border border-border">
            <Briefcase className="w-12 h-12 text-muted-foreground mx-auto mb-4" />
            <h3 className="text-lg font-semibold mb-2">
              {filterStatus ? "No applications with this status" : "No applications yet"}
            </h3>
            <p className="text-muted-foreground">
              {filterStatus
                ? "Try a different filter to see your applications."
                : "Start applying to jobs that match your interests."}
            </p>
          </div>
        )}
      </div>

      {/* Application Detail Modal */}
      {selectedApp && (
        <Dialog open={!!selectedApp} onOpenChange={() => setSelectedApp(null)}>
          <DialogContent className="max-w-2xl">
            <DialogHeader>
              <DialogTitle>{selectedApp.job?.title}</DialogTitle>
              <DialogDescription>{selectedApp.org?.name}</DialogDescription>
            </DialogHeader>
            <div className="space-y-4">
              <div>
                <p className="text-sm font-medium mb-2">Application Status</p>
                <Badge className={STATUS_CONFIG[selectedApp.application.status as keyof typeof STATUS_CONFIG].color}>
                  {STATUS_CONFIG[selectedApp.application.status as keyof typeof STATUS_CONFIG].label}
                </Badge>
              </div>
              {selectedApp.application.coverLetter && (
                <div>
                  <p className="text-sm font-medium mb-2">Cover Letter</p>
                  <p className="text-sm text-muted-foreground bg-muted rounded-lg p-3 whitespace-pre-wrap">
                    {selectedApp.application.coverLetter}
                  </p>
                </div>
              )}
              {selectedApp.application.cvUrl && (
                <div>
                  <p className="text-sm font-medium mb-2">CV/Resume</p>
                  <a
                    href={selectedApp.application.cvUrl}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="text-sm text-primary hover:underline flex items-center gap-1"
                  >
                    Download CV <Clock className="w-3 h-3" />
                  </a>
                </div>
              )}
            </div>
          </DialogContent>
        </Dialog>
      )}
    </div>
  );
}
