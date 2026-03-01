import { useState } from "react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Badge } from "@/components/ui/badge";
import { trpc } from "@/lib/trpc";
import Navbar from "@/components/Navbar";
import Footer from "@/components/Footer";
import { Search, DollarSign, Calendar, ExternalLink, Building2, AlertCircle, CheckCircle } from "lucide-react";

export default function Grants() {
  const [search, setSearch] = useState("");

  const { data: allGrants, isLoading } = trpc.grants.list.useQuery({ limit: 50, offset: 0 });
  const grants = allGrants?.filter(g =>
    !search ||
    g.title.toLowerCase().includes(search.toLowerCase()) ||
    g.funder?.toLowerCase().includes(search.toLowerCase()) ||
    g.description?.toLowerCase().includes(search.toLowerCase())
  );

  return (
    <div className="min-h-screen flex flex-col bg-background">
      <Navbar />

      <div className="bg-primary/5 border-b border-border py-8">
        <div className="container">
          <h1 className="text-3xl font-bold mb-2">Grants & Funding</h1>
          <p className="text-muted-foreground mb-6">Discover funding opportunities for NGOs and social sector organizations across India.</p>
          <div className="flex items-center gap-2 bg-white border border-border rounded-lg px-3 max-w-md">
            <Search className="w-4 h-4 text-muted-foreground shrink-0" />
            <Input
              placeholder="Search grants..."
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              className="border-0 shadow-none focus-visible:ring-0 p-0"
            />
          </div>
        </div>
      </div>

      <div className="container py-8 flex-1">
        {isLoading ? (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            {Array.from({ length: 6 }).map((_, i) => (
              <div key={i} className="bg-white rounded-xl border border-border p-5 animate-pulse">
                <div className="h-5 bg-muted rounded w-3/4 mb-3" />
                <div className="h-4 bg-muted rounded w-1/2 mb-2" />
                <div className="h-4 bg-muted rounded w-2/3" />
              </div>
            ))}
          </div>
        ) : grants && grants.length > 0 ? (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            {grants.map((grant) => {
              const deadline = grant.deadline ? new Date(grant.deadline) : null;
              const isExpired = deadline ? deadline < new Date() : false;
              const daysLeft = deadline ? Math.ceil((deadline.getTime() - Date.now()) / 86400000) : null;

              return (
                <div key={grant.id} className={`bg-white rounded-xl border border-border p-5 hover:shadow-md transition-shadow flex flex-col ${isExpired ? "opacity-70" : ""}`}>
                  <div className="flex items-start justify-between gap-3 mb-3">
                    <div className="flex-1 min-w-0">
                      <h3 className="font-semibold text-foreground line-clamp-2">{grant.title}</h3>
                      {grant.funder && (
                        <div className="flex items-center gap-1.5 text-sm text-muted-foreground mt-1">
                          <Building2 className="w-3.5 h-3.5" />{grant.funder}
                        </div>
                      )}
                    </div>
                    {isExpired ? (
                      <Badge variant="secondary" className="shrink-0 text-xs">Closed</Badge>
                    ) : daysLeft !== null && daysLeft <= 7 ? (
                      <Badge className="shrink-0 text-xs bg-red-100 text-red-700 border-0">
                        {daysLeft}d left
                      </Badge>
                    ) : null}
                  </div>

                  {grant.description && (
                    <p className="text-sm text-muted-foreground line-clamp-3 mb-4 flex-1">{grant.description}</p>
                  )}

                  <div className="space-y-2 text-xs text-muted-foreground mb-4">
                    {grant.amount && (
                      <div className="flex items-center gap-1.5">
                        <DollarSign className="w-3.5 h-3.5 text-green-600" />
                        <span className="font-medium text-green-700">{grant.amount}</span>
                      </div>
                    )}
                    {deadline && (
                      <div className={`flex items-center gap-1.5 ${isExpired ? "text-destructive" : ""}`}>
                        <Calendar className="w-3.5 h-3.5" />
                        {isExpired ? "Deadline passed" : `Deadline: ${deadline.toLocaleDateString("en-IN", { day: "numeric", month: "short", year: "numeric" })}`}
                      </div>
                    )}
                    {grant.causeArea && (
                      <div className="flex items-center gap-1.5">
                        <CheckCircle className="w-3.5 h-3.5 text-primary" />
                        {grant.causeArea}
                      </div>
                    )}
                  </div>

                  {grant.eligibility && (
                    <div className="bg-muted/50 rounded-lg p-3 mb-4">
                      <p className="text-xs font-medium mb-1">Eligibility</p>
                      <p className="text-xs text-muted-foreground line-clamp-2">{grant.eligibility}</p>
                    </div>
                  )}

                  {grant.applicationUrl && !isExpired && (
                    <a href={grant.applicationUrl} target="_blank" rel="noopener noreferrer">
                      <Button size="sm" className="w-full bg-primary hover:bg-primary/90 gap-1.5">
                        Apply Now <ExternalLink className="w-3.5 h-3.5" />
                      </Button>
                    </a>
                  )}
                </div>
              );
            })}
          </div>
        ) : (
          <div className="text-center py-20">
            <DollarSign className="w-16 h-16 text-muted-foreground mx-auto mb-4" />
            <h3 className="text-xl font-semibold mb-2">No grants found</h3>
            <p className="text-muted-foreground">
              {search ? "Try a different search term." : "No grants have been posted yet."}
            </p>
          </div>
        )}
      </div>

      <Footer />
    </div>
  );
}
