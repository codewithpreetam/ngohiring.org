import { useState } from "react";
import { Link } from "wouter";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Badge } from "@/components/ui/badge";
import { trpc } from "@/lib/trpc";
import Navbar from "@/components/Navbar";
import Footer from "@/components/Footer";
import { Search, Calendar, MapPin, Clock, ExternalLink, Video } from "lucide-react";



export default function Events() {
  const [search, setSearch] = useState("");

  const { data: allEvents, isLoading } = trpc.events.list.useQuery({ limit: 50, offset: 0 });
  const events = allEvents?.filter(e =>
    !search || e.title.toLowerCase().includes(search.toLowerCase()) ||
    e.description?.toLowerCase().includes(search.toLowerCase())
  );

  return (
    <div className="min-h-screen flex flex-col bg-background">
      <Navbar />

      <div className="bg-primary/5 border-b border-border py-8">
        <div className="container">
          <h1 className="text-3xl font-bold mb-2">NGO Events</h1>
          <p className="text-muted-foreground mb-6">Conferences, workshops, webinars, and training programs for social sector professionals.</p>
          <div className="flex items-center gap-2 bg-white border border-border rounded-lg px-3 max-w-md">
            <Search className="w-4 h-4 text-muted-foreground shrink-0" />
            <Input
              placeholder="Search events..."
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
        ) : events && events.length > 0 ? (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            {events.map((event) => {
              const startDate = new Date(event.eventDate ?? event.createdAt);
              const isPast = startDate < new Date();
              return (
                <div key={event.id} className={`bg-white rounded-xl border border-border overflow-hidden hover:shadow-md transition-shadow ${isPast ? "opacity-70" : ""}`}>
                    <div className="bg-primary/5 px-5 py-4 flex items-center gap-4">
                    <div className="text-center bg-white rounded-xl px-3 py-2 shadow-sm min-w-[52px]">
                      <div className="text-xs font-medium text-muted-foreground uppercase">{startDate.toLocaleDateString("en-IN", { month: "short" })}</div>
                      <div className="text-2xl font-bold text-primary leading-none">{startDate.getDate()}</div>
                    </div>
                    <div>
                      {isPast && <Badge variant="secondary" className="text-xs mb-1">Past Event</Badge>}
                      {event.isOnline && <span className="text-xs font-medium px-2.5 py-1 rounded-full bg-purple-100 text-purple-700">Online</span>}
                    </div>
                  </div>
                  <div className="p-5">
                    <h3 className="font-semibold text-foreground mb-2 line-clamp-2">{event.title}</h3>
                    {event.description && <p className="text-sm text-muted-foreground line-clamp-2 mb-3">{event.description}</p>}
                    <div className="space-y-1.5 text-xs text-muted-foreground">
                      <div className="flex items-center gap-1.5">
                        <Clock className="w-3.5 h-3.5" />
                        {startDate.toLocaleDateString("en-IN", { weekday: "short", day: "numeric", month: "short", year: "numeric" })}
                        {event.endDate && ` – ${new Date(event.endDate).toLocaleDateString("en-IN", { day: "numeric", month: "short" })}`}
                      </div>
                      {event.isOnline ? (
                        <div className="flex items-center gap-1.5 text-primary">
                          <Video className="w-3.5 h-3.5" /> Online Event
                        </div>
                      ) : event.location ? (
                        <div className="flex items-center gap-1.5">
                          <MapPin className="w-3.5 h-3.5" />{event.location}
                        </div>
                      ) : null}

                    </div>
                    {event.registrationUrl && !isPast && (
                      <a href={event.registrationUrl} target="_blank" rel="noopener noreferrer" className="mt-4 block">
                        <Button size="sm" className="w-full bg-primary hover:bg-primary/90 gap-1.5">
                          Register <ExternalLink className="w-3.5 h-3.5" />
                        </Button>
                      </a>
                    )}
                  </div>
                </div>
              );
            })}
          </div>
        ) : (
          <div className="text-center py-20">
            <Calendar className="w-16 h-16 text-muted-foreground mx-auto mb-4" />
            <h3 className="text-xl font-semibold mb-2">No events found</h3>
            <p className="text-muted-foreground">
              {search ? "Try a different search term." : "No upcoming events have been posted yet."}
            </p>
          </div>
        )}
      </div>

      <Footer />
    </div>
  );
}
