import { Link } from "wouter";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Briefcase, Mail, Phone, MapPin, Twitter, Linkedin, Facebook, Instagram } from "lucide-react";
import { useState } from "react";
import { trpc } from "@/lib/trpc";
import { toast } from "sonner";

export default function Footer() {
  const [email, setEmail] = useState("");

  const subscribeMutation = trpc.newsletter.subscribe.useMutation({
    onSuccess: () => {
      toast.success("Subscribed! You'll receive our latest NGO job alerts.");
      setEmail("");
    },
    onError: (err) => {
      toast.error(err.message || "Failed to subscribe. Please try again.");
    },
  });

  const handleSubscribe = (e: React.FormEvent) => {
    e.preventDefault();
    if (!email) return;
    subscribeMutation.mutate({ email });
  };

  return (
    <footer className="bg-[oklch(0.15_0.04_210)] text-[oklch(0.92_0.01_200)]">
      {/* Newsletter Banner */}
      <div className="border-b border-white/10">
        <div className="container py-10">
          <div className="flex flex-col md:flex-row items-center justify-between gap-6">
            <div>
              <h3 className="text-xl font-bold text-white">Stay Updated with NGO Opportunities</h3>
              <p className="text-sm text-white/60 mt-1">Get the latest jobs, events, and grants delivered to your inbox.</p>
            </div>
            <form onSubmit={handleSubscribe} className="flex gap-2 w-full md:w-auto">
              <Input
                type="email"
                placeholder="Enter your email"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                className="bg-white/10 border-white/20 text-white placeholder:text-white/40 focus:border-[oklch(0.78_0.17_75)] min-w-[240px]"
                required
              />
              <Button
                type="submit"
                disabled={subscribeMutation.isPending}
                className="bg-[oklch(0.78_0.17_75)] text-[oklch(0.15_0.05_75)] hover:bg-[oklch(0.72_0.17_75)] shrink-0"
              >
                {subscribeMutation.isPending ? "..." : "Subscribe"}
              </Button>
            </form>
          </div>
        </div>
      </div>

      {/* Main Footer */}
      <div className="container py-12">
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10">
          {/* Brand */}
          <div className="lg:col-span-1">
            <Link href="/" className="flex items-center gap-2 mb-4">
              <div className="w-8 h-8 rounded-lg bg-primary flex items-center justify-center">
                <Briefcase className="w-4 h-4 text-primary-foreground" />
              </div>
              <span className="font-bold text-xl text-white" style={{ fontFamily: "'Plus Jakarta Sans', sans-serif" }}>
                NGO<span className="text-[oklch(0.78_0.17_75)]">Hiring</span>
              </span>
            </Link>
            <p className="text-sm text-white/60 leading-relaxed mb-5">
              India's dedicated platform connecting passionate professionals with NGOs and social sector organizations making a difference.
            </p>
            <div className="flex gap-3">
              {[
                { icon: Twitter, href: "#", label: "Twitter" },
                { icon: Linkedin, href: "#", label: "LinkedIn" },
                { icon: Facebook, href: "#", label: "Facebook" },
                { icon: Instagram, href: "#", label: "Instagram" },
              ].map(({ icon: Icon, href, label }) => (
                <a
                  key={label}
                  href={href}
                  aria-label={label}
                  className="w-8 h-8 rounded-full bg-white/10 flex items-center justify-center hover:bg-[oklch(0.78_0.17_75)] hover:text-[oklch(0.15_0.05_75)] transition-colors"
                >
                  <Icon className="w-4 h-4" />
                </a>
              ))}
            </div>
          </div>

          {/* Quick Links */}
          <div>
            <h4 className="font-semibold text-white mb-4">Quick Links</h4>
            <ul className="space-y-2.5">
              {[
                { href: "/jobs", label: "Browse Jobs" },
                { href: "/events", label: "Events" },
                { href: "/grants", label: "Grants" },
                { href: "/news", label: "News & Blog" },
                { href: "/contact", label: "Contact Us" },
                { href: "/about", label: "About Us" },
              ].map(({ href, label }) => (
                <li key={href}>
                  <Link href={href} className="text-sm text-white/60 hover:text-[oklch(0.78_0.17_75)] transition-colors">
                    {label}
                  </Link>
                </li>
              ))}
            </ul>
          </div>

          {/* For Organizations */}
          <div>
            <h4 className="font-semibold text-white mb-4">For Organizations</h4>
            <ul className="space-y-2.5">
              {[
                { href: "/register?type=employer", label: "Register as NGO" },
                { href: "/employer/post-job", label: "Post a Job" },
                { href: "/employer/dashboard", label: "Employer Dashboard" },
                { href: "/employer/post-job", label: "Post an Event" },
                { href: "/about#pricing", label: "Pricing" },
              ].map(({ href, label }) => (
                <li key={label}>
                  <Link href={href} className="text-sm text-white/60 hover:text-[oklch(0.78_0.17_75)] transition-colors">
                    {label}
                  </Link>
                </li>
              ))}
            </ul>
          </div>

          {/* Contact */}
          <div>
            <h4 className="font-semibold text-white mb-4">Contact</h4>
            <ul className="space-y-3">
              <li className="flex items-start gap-2.5 text-sm text-white/60">
                <Mail className="w-4 h-4 mt-0.5 shrink-0 text-[oklch(0.78_0.17_75)]" />
                <a href="mailto:hello@ngohiring.org" className="hover:text-white transition-colors">
                  hello@ngohiring.org
                </a>
              </li>
              <li className="flex items-start gap-2.5 text-sm text-white/60">
                <Phone className="w-4 h-4 mt-0.5 shrink-0 text-[oklch(0.78_0.17_75)]" />
                <span>+91 98765 43210</span>
              </li>
              <li className="flex items-start gap-2.5 text-sm text-white/60">
                <MapPin className="w-4 h-4 mt-0.5 shrink-0 text-[oklch(0.78_0.17_75)]" />
                <span>New Delhi, India</span>
              </li>
            </ul>
          </div>
        </div>
      </div>

      {/* Bottom Bar */}
      <div className="border-t border-white/10">
        <div className="container py-5 flex flex-col sm:flex-row items-center justify-between gap-3">
          <p className="text-xs text-white/40">
            &copy; {new Date().getFullYear()} NGO Hiring (ngohiring.org). All rights reserved.
          </p>
          <div className="flex gap-4 text-xs text-white/40">
            <Link href="/privacy" className="hover:text-white/70 transition-colors">Privacy Policy</Link>
            <Link href="/terms" className="hover:text-white/70 transition-colors">Terms of Service</Link>
            <Link href="/sitemap.xml" className="hover:text-white/70 transition-colors">Sitemap</Link>
          </div>
        </div>
      </div>
    </footer>
  );
}
